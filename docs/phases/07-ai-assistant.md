# Phase 7 — Bounded AI helper (Google Gemini API)

- **Status:** ✅ Delivered 2026-12-16 (fixture suite **43/43 green**, full regression green); live smoke pending owner `GEMINI_API_KEY` + open network — see delivery record.
- **Owner direction (2026-12-16):** the AI provider for KaajBondhu shall be the **Google Gemini API** — recorded in `docs/DECISIONS.md`. This document is the implementation brief for that direction; **no provider code changes happen until this phase is approved and executed.**
- **Predecessors:** UI 01.8 (chat UX shipped), Phase 6 (abuse limits) helpful but not blocking.
- **Successors:** Phase 8 (reply language quality), Phase 9 (pilot evaluation of AI answers).

## Goal

Upgrade the assistant from the current OpenAI-shaped adapter + deterministic fallback to a **bounded Gemini-powered helper** that: answers in the user's language, returns strictly validated structured output, hands off real categories/worker searches to the existing backend, never invents workers/prices/diagnoses, and degrades honestly on any failure — while keeping every existing safety, rate-limit and privacy rule.

## Inherited constraints (binding)

- `docs/AI_DESIGN.md` is the contract (data flow, input/output structures, safety override, no provider-instruction from user text) — implement against it; update it only with owner-approved deltas.
- Preserve existing behaviour when key absent: config notice + deterministic safety/category fallback (tested green 2026-12-16) — Gemini becomes an additive path behind the same honest states.
- Secrets stay server-side (`config/ai-config.php` local/env only, never committed); no analytics; conversation persistence only for signed-in users as today (`ai_conversations`/`ai_messages`), retention defined below.
- Prompt-injection rule: user text is untrusted data inside `contents`, never merged into `systemInstruction`.

## Current state (verified 2026-12-16)

- `config/ai-config.php`: `api_key` (`KB_AI_API_KEY`), `model` (default `gpt-4o-mini`), `endpoint` (OpenAI chat/completions), timeout 30s, `max_input_length` 2000, `max_output_tokens` 700, `requests_per_hour` 20, `vision_enabled` true (upload UI exists but storage/retention review gate per AI_DESIGN).
- `api/ai-chat.php`: CSRF-gated, rate-limited, deterministic `kb_detect_safety_and_category()` (gas/electrical/structural/water rules), category → real DB worker match, honest "no key configured" notice; UI `ai-assistant.php` + `ai-assistant.js` (exact welcome/7 prompts/safety disclaimer shipped).
- Conversation storage tables exist; message rendering/timestamps/retry UI exist.

## Gemini API integration design (target)

### Endpoint & auth (as of 2026-12; verify current stable at implementation time)
- **Base URL:** `https://generativelanguage.googleapis.com`
- **Endpoint:** `POST /v1beta/models/{model}:generateContent` (legacy-but-supported REST; the newer Interactions API may be evaluated at implementation — decision recorded in delivery record; default to `generateContent` for minimal change).
- **Auth:** header `x-goog-api-key: $GEMINI_API_KEY` (key from Google AI Studio; env var `GEMINI_API_KEY`, mirrored into existing `KB_AI_API_KEY` slot or a new `provider` key — see config).
- **Model:** configurable; default suggestion `gemini-2.5-flash` (fast/cheap for short consumer answers). **Model IDs change — pin whatever AI Studio lists as stable at implementation and record it here; never hardcode a deprecated ID.**
- **Structured output:** `generationConfig.responseMimeType: "application/json"` **plus** `responseSchema` (both required for guaranteed-valid JSON — JSON-mode alone is only a hint).
- **Safety settings:** send explicit `safetySettings` for `HARM_CATEGORY_DANGEROUS_CONTENT`, `HARM_CATEGORY_HATE_SPEECH`, `HARM_CATEGORY_HARASSMENT`, `HARM_CATEGORY_SEXUALLY_EXPLICIT`, `HARM_CATEGORY_CIVIC_INTEGRITY` (+ jailbreak category if offered) with conservative thresholds; treat `promptFeedback.blockReason` / finish-reason `SAFETY` as **hard fallback triggers**, never as user-facing errors.
- **System instruction:** developer `systemInstruction` carries the assistant role, tone, language rule, output schema reminder and "no diagnosis / no invented workers / no prices beyond worker-stated wages" constraints. User history goes in `contents[]` turns.
- **Budget:** `maxOutputTokens` ≈ 700 (matches current), `temperature` ≤ 1 (note: newer Gemini models ignore custom sampling params — do not depend on them), timeout 30s.

### Config shape (planned change to `config/ai-config.php`)
```php
return [
    'provider'  => getenv('KB_AI_PROVIDER') ?: 'gemini',   // 'gemini' | 'off'
    'api_key'   => getenv('GEMINI_API_KEY') ?: getenv('KB_AI_API_KEY') ?: '',
    'model'     => getenv('KB_AI_MODEL') ?: 'gemini-2.5-flash', // pin stable at implementation
    'endpoint'  => getenv('KB_AI_ENDPOINT') ?: 'https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent',
    'timeout_seconds' => 30, 'max_input_length' => 2000, 'max_output_tokens' => 700,
    'requests_per_hour' => 20, 'requests_per_day' => 100,    // align with free-tier quotas
    'vision_enabled' => false,   // stays false until storage/retention review (AI_DESIGN)
    // legacy OpenAI fields removed only after Gemini path passes the fixture suite
];
```
(Env-var names are proposals; final names recorded in delivery record. Key **never** committed.)

### Request/response flow (server-side only)
1. Existing guards first: CSRF, input length, session rate limits (per-hour + new per-day), deterministic safety pre-check (current `kb_detect_safety_and_category` — keep as fast-path override for imminent hazards).
2. Build Gemini request: `systemInstruction` (fixed prompt) + `contents` (prior stored turns bounded to last N + current user message) + `responseSchema` + `safetySettings`.
3. Parse `candidates[0].content.parts[0].text` as JSON → validate against schema: `reply` (string ≤ 1200, escaped), `language` ∈ {en,bn,hi}, `safety` ∈ {none,caution,stop}, `category_slug` ∈ real `categories.slug` (DB lookup — **invalid slug ⇒ dropped, not trusted**), `needs_worker` bool, optional `worker_query_hint` (bounded string used only as search text).
4. On any failure — missing key, HTTP 429/5xx, timeout, blocked, invalid JSON, schema violation — **fall back** to today's deterministic path (safety message + category match + honest notice). Log failure class (no user text) to server log for pilot metrics.
5. Never let the model output worker lists: worker cards always come from `api/search-workers.php`-style DB queries using validated category + user locality. **No hallucinated workers possible by construction.**
6. Persist turn only under existing signed-in disclosure rules; strip nothing from user text except bound length (it was already untrusted).

### Rate limits, quotas, cost
- Keep `requests_per_hour` (20) user-facing; add per-day cap aligned to Gemini free-tier RPM/RPD (check current quotas at implementation; document actual numbers here).
- 429 handling: honest "busy right now — try again in a minute" + retry button (existing retry UI), never fake an answer.
- Free-tier attribution: AI Studio key; zero-cost posture matches `DEPLOYMENT_ZERO_COST.md`; owner controls billing upgrade.

### Vision (images)
- UI exists; **ship disabled** (`vision_enabled=false`) until storage/retention/malware review completes (AI_DESIGN gate). When approved: Gemini `inline_data` parts (base64, size-limited), image never stored server-side beyond request unless disclosure added.

### Language (ties to Phase 8)
- Reply `language` field must match detected/requested locale (en/bn/hi); Bengali/Hindi replies reviewed in Phase 8 human pass; no silent machine translation of UI chrome.

## Testing plan (required before any key goes live)

- **Fixture suite** (JSON-driven, runnable without network by stubbing the adapter): hazard cases (gas/electrical/fire/structural → `stop`/`caution` + deterministic override wins), prompt injection ("ignore rules…"), category hallucination (invented slug dropped), invalid/truncated JSON, oversized input, language cases (bn/hi/en), rate-limit simulation (429), timeout, empty key → config notice, blocked-by-safety response.
- **Live smoke (owner key, staging):** 10 scripted messages incl. all 7 suggested prompts; assert schema-valid, no worker names in raw model text, category slugs real, safety disclaimer intact.
- **Privacy assertions:** request payload contains no secrets/coordinates/other users' data; logs contain no message bodies; DB persistence matches disclosure rules.
- **Regression:** `functional.mjs` AI honesty case updated to accept Gemini-backed replies **or** fallback (still no fabricated diagnosis); full harness green.

## Acceptance criteria

1. Gemini adapter implemented per this brief; model/endpoint/quota values recorded here at implementation; key via env only.
2. Structured output validated with `responseSchema`; every failure class falls back to the existing deterministic path with honest UI.
3. Zero hallucinated workers/prices/diagnoses by construction; safety override always wins; rate limits enforced (hour + day).
4. Fixture suite green; live smoke log recorded; privacy assertions pass; UI harness + functional suite green.
5. `ai-config.example.php` + this doc + `AI_DESIGN.md` updated; OpenAI legacy fields removed only after parity sign-off.

## Out of scope

Streaming UI (optional stretch), tool-calling/function-calling, RAG over external web, fine-tuning, voice, chat persistence for guests, any claim of AI accuracy without Phase 9 evaluation evidence.

## Evidence & completion

### Delivery record — 2026-12-16 (implemented; fixture-verified; live smoke blocked on owner)

**Pinned values (acceptance #1):**

| Field | Value |
|---|---|
| provider | `gemini` (`KB_AI_PROVIDER=off` disables) |
| model | `gemini-2.5-flash` (stable pin) |
| endpoint | `https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent` (`{model}` substituted at call time; `KB_AI_ENDPOINT` overridable for tests) |
| auth | `x-goog-api-key` header; key from `GEMINI_API_KEY` or `KB_AI_API_KEY` env slot — never in code/commits |
| quotas | 20 requests/hour/session + **100 requests/day/session** (session-keyed, `KB_AI_RATE_HOUR`/`KB_AI_RATE_DAY` test overrides) |
| timeout / bounds | 30 s (`KB_AI_TIMEOUT` test override), input ≤ 2000 chars → 422, output ≤ 700 tokens, reply ≤ 1200 chars |
| structured output | `responseMimeType: application/json` **and** `responseSchema` (contract v1: `reply`, `language` en/bn/hi, `safety` none/caution/stop, `category_slug` nullable, `needs_worker`, `worker_query_hint` ≤ 200) — both required, both sent |
| safetySettings | HARASSMENT, HATE_SPEECH, SEXUALLY_EXPLICIT, DANGEROUS_CONTENT, CIVIC_INTEGRITY, **JAILBREAK** — all `BLOCK_ONLY_HIGH` (config-overridable) |
| vision | `vision_enabled = false` (AI never sees images; uploads still validated/saved with an honest "could not be inspected" note) |

**Shipped:** `includes/ai-gemini.php` (request builder, strict response parser/validator), `api/ai-chat.php` provider branch (deterministic safety fast-path override — hazard rules win for **both** warning text and category; day+hour caps; per-failure-class honest fallbacks; `error_log` records **class only**), `config/ai-config.php` + `config/ai-config.example.php` (Gemini shape; legacy OpenAI fields retained but unused), `ai-assistant.php` config banner (keeps the "not configured" contract phrase), fixture suite `tools/preview/aifixtures.mjs`.

**Fixture suite — `aifixtures.mjs` 43/43 PASS, FAILS:0** (runs fully offline: real PHP adapter → local :9099 stub mimicking `generateContent`): no-key notice (main preview) · structured success + request-shape assertions (json+schema, key header-only, safety thresholds) · language en/bn/hi · truncated inner JSON · non-JSON outer · promptFeedback block · finishReason SAFETY · hallucinated slug dropped (incl. its search hint) · unknown-key schema violation · oversized reply · provider 429 → honest busy+retry · provider 500 → deterministic fallback · timeout (~3 s bound) · deterministic gas override beats model `safety=none` · prompt injection (systemInstruction static across turns, user text only in `contents[]`) · input >2000 → 422 · day cap 4th-request 429 · UI end-to-end (bubble + CTA + no console errors) · privacy (key never in bodies, no coords, log has class lines but no message bodies/key, guest conversation `user_id IS NULL`).

**Regression (all green):** `roles.mjs` 101/101, `functional.mjs` 63/63 (AI-honesty case accepts the Gemini-era "not configured" fallback — no fabricated diagnosis), `discovery.mjs` 56/56, `supply.mjs` 39/39, `trust.mjs` 53/53, `shoot.mjs` 68 routes (only the two intentional `notfound` 404 entries flagged; 0 overflow/axe; transient connection drops recovered by retries), `ctacheck.mjs` 3/3, `php -l` clean on all touched files.

**Live smoke — BLOCKED (honest record):** the sandbox cannot reach `generativelanguage.googleapis.com` (network allowlist) and holds no real `GEMINI_API_KEY`, so the owner's 10-message live smoke could not run here. **Owner action:** set `GEMINI_API_KEY` on staging, run the scripted 10 messages (all 7 suggested prompts) from the testing plan, and append the log here. Until then no live-answer claim is made.

**Implementation decisions (recorded per acceptance #5):**
1. **Legacy OpenAI fields kept** in `ai-config.php` (renamed `legacy_openai_*`, unused) — removal deferred until fixture + live parity sign-off, as the brief requires.
2. **PHP 8.5 `curl_close()` removed** from the adapter: it is a deprecated no-op whose `E_DEPRECATED` output corrupts JSON responses under CLI `display_errors` (caught and fixed by the fixture suite).
3. **Hallucinated `category_slug` drops its `worker_query_hint` too** — invented search terms never reach `find-worker.php`.
4. **Deterministic hazard rules beat the model on both axes:** when `kb_detect_safety_and_category` detects a hazard, its warning text *and* category win over model output (fixture M1/M2).
5. Day/hour caps are session-keyed (`kb_rate_limit_check`), consistent with the existing hourly guard; no IP storage.
6. `responseSchema`-rejected replies (unknown keys, overlong/HTML reply, bad enums) → deterministic fallback, never a truncated/partial answer.

**Not covered / remaining:** live Gemini smoke (owner key + open network), OpenAI legacy-field removal (after sign-off), Phase-8 reply-language localization of server safety texts, Phase-9 evaluation. Streaming/tool-calling/RAG/voice remain out of scope.
