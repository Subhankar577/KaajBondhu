<?php
/**
 * KaajBondhu - AI Configuration (EXAMPLE - copy to ai-config.php and fill in your key)
 * NEVER commit ai-config.php with a real key to a public repository.
 * Phase 7 provider: Google Gemini API (https://generativelanguage.googleapis.com).
 * On the server you can set these via environment variables:
 *   GEMINI_API_KEY (or KB_AI_API_KEY slot), KB_AI_MODEL, KB_AI_ENDPOINT, KB_AI_PROVIDER
 */
declare(strict_types=1);

require_once __DIR__ . '/env.php'; // loads the repository-root .env (no-op if absent)

return [
    'provider' => getenv('KB_AI_PROVIDER') ?: 'gemini', // 'gemini' | 'off'
    'enabled' => true,
    'api_key' => getenv('GEMINI_API_KEY') ?: getenv('KB_AI_API_KEY') ?: '', // AI Studio key: AIza...
    'model' => getenv('KB_AI_MODEL') ?: 'gemini-2.5-flash', // pin a stable model
    'endpoint' => getenv('KB_AI_ENDPOINT') ?: 'https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent',
    'timeout_seconds' => (int)(getenv('KB_AI_TIMEOUT') ?: 30),
    'max_input_length' => 2000,
    'max_output_tokens' => 700,
    'requests_per_hour' => (int)(getenv('KB_AI_RATE_HOUR') ?: 20),
    'requests_per_day' => (int)(getenv('KB_AI_RATE_DAY') ?: 100),
    'vision_enabled' => false, // AI_DESIGN gate: keep false until the vision evaluation section passes
    'safety_categories' => [
        'HARM_CATEGORY_HARASSMENT',
        'HARM_CATEGORY_HATE_SPEECH',
        'HARM_CATEGORY_SEXUALLY_EXPLICIT',
        'HARM_CATEGORY_DANGEROUS_CONTENT',
        'HARM_CATEGORY_CIVIC_INTEGRITY',
        'HARM_CATEGORY_JAILBREAK',
    ],
];
