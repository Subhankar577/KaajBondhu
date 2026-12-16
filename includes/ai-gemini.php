<?php
/**
 * KaajBondhu - Google Gemini adapter (phase 7).
 * Pure request-building / response-validation helpers used by api/ai-chat.php.
 *
 * Structured output contract (v1):
 *   reply (string <=1200, no HTML), language (en|bn|hi), safety (none|caution|stop),
 *   category_slug (string|null, DB-validated), needs_worker (bool), worker_query_hint (string|null <=200)
 *
 * Prompt-injection rule (binding): user text lives ONLY inside contents[] as untrusted
 * data; systemInstruction is static and never receives user input.
 *
 * Every failure class returns a machine-readable fail_class so the caller can log the
 * CLASS ONLY (never user text, never keys) and fall back to the deterministic path.
 */
declare(strict_types=1);

/** responseSchema (v1) — structured output, validated together with responseMimeType. */
function kb_gemini_response_schema(): array
{
    return [
        'type' => 'OBJECT',
        'properties' => [
            'reply' => ['type' => 'STRING'],
            'language' => ['type' => 'STRING', 'enum' => ['en', 'bn', 'hi']],
            'safety' => ['type' => 'STRING', 'enum' => ['none', 'caution', 'stop']],
            'category_slug' => ['type' => 'STRING', 'nullable' => true],
            'needs_worker' => ['type' => 'BOOLEAN'],
            'worker_query_hint' => ['type' => 'STRING'],
        ],
        'required' => ['reply', 'language', 'safety', 'needs_worker'],
        'propertyOrdering' => ['reply', 'language', 'safety', 'category_slug', 'needs_worker', 'worker_query_hint'],
    ];
}

function kb_gemini_safety_settings(array $cfg): array
{
    $cats = $cfg['safety_categories'] ?? [
        'HARM_CATEGORY_HARASSMENT',
        'HARM_CATEGORY_HATE_SPEECH',
        'HARM_CATEGORY_SEXUALLY_EXPLICIT',
        'HARM_CATEGORY_DANGEROUS_CONTENT',
        'HARM_CATEGORY_CIVIC_INTEGRITY',
        'HARM_CATEGORY_JAILBREAK',
    ];
    $out = [];
    foreach ($cats as $c) {
        $out[] = ['category' => (string)$c, 'threshold' => 'BLOCK_ONLY_HIGH'];
    }
    return $out;
}

/**
 * Build the generateContent request body.
 * @param array $history list of ['role' => 'user'|'model', 'text' => string] oldest-first
 */
function kb_gemini_build_request(array $cfg, string $systemPrompt, array $history, string $userText): array
{
    $contents = [];
    foreach ($history as $h) {
        $role = (($h['role'] ?? 'user') === 'model') ? 'model' : 'user';
        $text = (string)($h['text'] ?? '');
        if ($text === '') {
            continue;
        }
        $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
    }
    // Current user turn — untrusted data, never merged into systemInstruction.
    $contents[] = ['role' => 'user', 'parts' => [['text' => $userText]]];

    return [
        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents' => $contents,
        'generationConfig' => [
            'responseMimeType' => 'application/json', // required with responseSchema
            'responseSchema' => kb_gemini_response_schema(),
            'maxOutputTokens' => (int)($cfg['max_output_tokens'] ?? 700),
            'temperature' => 0.4, // newer models may ignore sampling params — do not depend on it
        ],
        'safetySettings' => kb_gemini_safety_settings($cfg),
    ];
}

/** Resolve the endpoint template ({model} placeholder) for the configured model. */
function kb_gemini_endpoint(array $cfg): string
{
    $model = rawurlencode((string)($cfg['model'] ?? 'gemini-2.5-flash'));
    $endpoint = (string)($cfg['endpoint'] ?? '');
    return str_replace('{model}', $model, $endpoint);
}

/**
 * POST the request to Gemini. Returns:
 *   ok (bool), status (int), body (string), fail_class:
 *   ''|timeout|transport|rate_limited|server_error|request_error
 * NEVER logs anything here — caller logs fail_class + status only.
 */
function kb_gemini_call(array $cfg, array $body): array
{
    $url = kb_gemini_endpoint($cfg);
    if ($url === '') {
        return ['ok' => false, 'status' => 0, 'body' => '', 'fail_class' => 'request_error'];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . (string)($cfg['api_key'] ?? ''),
        ],
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => max(1, (int)($cfg['timeout_seconds'] ?? 30)),
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $raw = curl_exec($ch);
    $err = (string)curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // no curl_close(): deprecated no-op since PHP 8.0 — calling it emits E_DEPRECATED
    // output that corrupts JSON responses under CLI display_errors.

    if ($raw === false) {
        $class = (stripos($err, 'timed out') !== false || stripos($err, 'timeout') !== false)
            ? 'timeout' : 'transport';
        return ['ok' => false, 'status' => 0, 'body' => '', 'fail_class' => $class];
    }
    if ($status === 429) {
        return ['ok' => false, 'status' => 429, 'body' => '', 'fail_class' => 'rate_limited'];
    }
    if ($status >= 500) {
        return ['ok' => false, 'status' => $status, 'body' => '', 'fail_class' => 'server_error'];
    }
    if ($status < 200 || $status >= 300) {
        return ['ok' => false, 'status' => $status, 'body' => '', 'fail_class' => 'request_error'];
    }
    return ['ok' => true, 'status' => $status, 'body' => (string)$raw, 'fail_class' => ''];
}

/**
 * Parse + strictly validate a Gemini generateContent response.
 * Returns:
 *   ok=true  → ['ok'=>true, 'blocked'=>false, 'fail_class'=>'', 'data'=>[...normalized...]]
 *   blocked  → safety/refusal block (hard fallback, never a user-facing error)
 *   invalid  → invalid_json | schema_violation (hard fallback)
 * category_slug rules: invalid/hallucinated slugs are DROPPED to null (never trusted),
 * everything else that violates the contract rejects the whole reply.
 */
function kb_gemini_parse_response(string $raw, array $validSlugs): array
{
    $outer = json_decode($raw, true);
    if (!is_array($outer)) {
        return ['ok' => false, 'blocked' => false, 'fail_class' => 'invalid_json'];
    }

    $blockReason = $outer['promptFeedback']['blockReason'] ?? null;
    if (is_string($blockReason) && $blockReason !== '') {
        return ['ok' => false, 'blocked' => true, 'fail_class' => 'safety_block'];
    }

    $cand = $outer['candidates'][0] ?? null;
    if (!is_array($cand)) {
        return ['ok' => false, 'blocked' => false, 'fail_class' => 'invalid_json'];
    }
    $finish = (string)($cand['finishReason'] ?? '');
    if (in_array($finish, ['SAFETY', 'RECITATION', 'BLOCKLIST'], true)) {
        return ['ok' => false, 'blocked' => true, 'fail_class' => 'safety_block'];
    }

    $text = '';
    foreach (($cand['content']['parts'] ?? []) as $p) {
        if (is_array($p) && isset($p['text']) && is_string($p['text'])) {
            $text .= $p['text'];
        }
    }
    $inner = json_decode(trim($text), true);
    if (!is_array($inner)) {
        return ['ok' => false, 'blocked' => false, 'fail_class' => 'invalid_json'];
    }

    $allowed = ['reply', 'language', 'safety', 'category_slug', 'needs_worker', 'worker_query_hint'];
    foreach (array_keys($inner) as $k) {
        if (!in_array($k, $allowed, true)) { // unknown keys → reject (contract §4)
            return ['ok' => false, 'blocked' => false, 'fail_class' => 'schema_violation'];
        }
    }
    foreach (['reply', 'language', 'safety', 'needs_worker'] as $req) {
        if (!array_key_exists($req, $inner)) {
            return ['ok' => false, 'blocked' => false, 'fail_class' => 'schema_violation'];
        }
    }

    $reply = trim((string)$inner['reply']);
    if ($reply === '' || mb_strlen($reply) > 1200) {
        return ['ok' => false, 'blocked' => false, 'fail_class' => 'schema_violation'];
    }
    if (preg_match('/<[a-z\/!][^>]*>/i', $reply)) { // HTML rejected
        return ['ok' => false, 'blocked' => false, 'fail_class' => 'schema_violation'];
    }

    $language = (string)$inner['language'];
    if (!in_array($language, ['en', 'bn', 'hi'], true)) {
        return ['ok' => false, 'blocked' => false, 'fail_class' => 'schema_violation'];
    }
    $safety = (string)$inner['safety'];
    if (!in_array($safety, ['none', 'caution', 'stop'], true)) {
        return ['ok' => false, 'blocked' => false, 'fail_class' => 'schema_violation'];
    }
    if (!is_bool($inner['needs_worker'])) {
        return ['ok' => false, 'blocked' => false, 'fail_class' => 'schema_violation'];
    }

    $slug = $inner['category_slug'] ?? null;
    $slugDropped = false;
    if ($slug !== null && $slug !== '') {
        $slug = trim((string)$slug);
        if (!isset($validSlugs[$slug])) {
            $slug = null; // hallucinated slug → dropped, never trusted
            $slugDropped = true;
        }
    } else {
        $slug = null;
    }

    $hint = $inner['worker_query_hint'] ?? null;
    if ($slugDropped && $hint !== null) {
        $hint = null; // hint arrived with the hallucinated slug → drop it too (never feed invented search terms)
    }
    if ($hint !== null) {
        if (!is_string($hint) || mb_strlen($hint) > 200) {
            return ['ok' => false, 'blocked' => false, 'fail_class' => 'schema_violation'];
        }
        $hint = trim($hint);
        if ($hint === '') {
            $hint = null;
        }
    }

    return ['ok' => true, 'blocked' => false, 'fail_class' => '', 'data' => [
        'reply' => $reply,
        'language' => $language,
        'safety' => $safety,
        'category_slug' => $slug,
        'needs_worker' => $inner['needs_worker'],
        'worker_query_hint' => $hint,
    ]];
}
