<?php
/**
 * KaajBondhu - AI Configuration (LOCAL / PRIVATE - do not publish with a real key)
 * Phase 7: Google Gemini provider (owner direction, see docs/DECISIONS.md #20).
 * Key comes from the environment only (GEMINI_API_KEY or the KB_AI_API_KEY slot) and is never committed.
 * If the key is empty or provider is 'off', the AI assistant shows a clear "not configured" notice
 * and the rest of the website keeps working normally (deterministic safety fallback).
 *
 * NOTE: legacy OpenAI fields are intentionally KEPT (unused) until the Gemini path
 * passes fixture + LIVE parity sign-off — see docs/phases/07-ai-assistant.md delivery record.
 */
declare(strict_types=1);

require_once __DIR__ . '/env.php'; // loads the repository-root .env (no-op if absent)

return [
    'provider' => getenv('KB_AI_PROVIDER') ?: 'gemini', // 'gemini' | 'off'
    'enabled' => true,
    'api_key' => getenv('GEMINI_API_KEY') ?: getenv('KB_AI_API_KEY') ?: '',
    'model' => getenv('KB_AI_MODEL') ?: 'gemini-2.5-flash', // pinned stable at implementation
    'endpoint' => getenv('KB_AI_ENDPOINT') ?: 'https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent',
    'timeout_seconds' => (int)(getenv('KB_AI_TIMEOUT') ?: 30),
    'max_input_length' => 2000,
    'max_output_tokens' => 700,
    'requests_per_hour' => (int)(getenv('KB_AI_RATE_HOUR') ?: 20),
    'requests_per_day' => (int)(getenv('KB_AI_RATE_DAY') ?: 100),
    'vision_enabled' => false, // stays FALSE per AI_DESIGN gate (AI never sees images)
    'safety_categories' => [ // Gemini harm categories (jailbreak included per phase-07 brief)
        'HARM_CATEGORY_HARASSMENT',
        'HARM_CATEGORY_HATE_SPEECH',
        'HARM_CATEGORY_SEXUALLY_EXPLICIT',
        'HARM_CATEGORY_DANGEROUS_CONTENT',
        'HARM_CATEGORY_CIVIC_INTEGRITY',
        'HARM_CATEGORY_JAILBREAK',
    ],
    // ---- Legacy OpenAI fields (unused while provider=gemini; remove after live parity sign-off) ----
    'legacy_openai_model' => 'gpt-4o-mini',
    'legacy_openai_endpoint' => 'https://api.openai.com/v1/chat/completions',
];
