<?php
/**
 * KaajBondhu - Report Worker Profile API (api/report-worker.php)
 * Phase 6: fixed reason enum + optional note, login-gated (honest receipt),
 * per-reporter daily limit (DB-counted), reporter identity never public.
 * Backward compatible: a legacy free-text reason is stored as reason_enum='other'.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

$user = kb_current_user();
if (!$user) {
    kb_json_response(false, 'Please sign in to file a report — this gives you an honest receipt and keeps reporting accountable.', null, 401);
}

if (!kb_rate_limit_check('report_worker', 10, 3600)) {
    kb_json_response(false, 'Too many reports submitted recently. Please try again later.', null, 429);
}

$workerId = isset($input['worker_id']) && ctype_digit((string)$input['worker_id']) ? (int)$input['worker_id'] : 0;
$reasonRaw = kb_clean((string)($input['reason'] ?? ''), 250);
$note = kb_clean((string)($input['note'] ?? $input['description'] ?? ''), 1500);

$reasonEnum = $reasonRaw;
if (!in_array($reasonEnum, ['fake_profile', 'wrong_trade', 'abusive_behaviour', 'demo_confusion', 'other'], true)) {
    // Legacy client (free-text reason): keep the text, classify honestly as 'other'.
    $reasonEnum = 'other';
}
if ($reasonRaw === '' || mb_strlen($reasonRaw) < 3) {
    kb_json_response(false, 'Please select a reason for reporting.', null, 422);
}

$worker = kb_get_worker_by_id($workerId);
if (!$worker) {
    kb_json_response(false, 'Worker profile not found.', null, 404);
}

// Per-reporter per-day limit (real rows, not session counters).
$reporterId = (int)$user['id'];
try {
    // Calendar-day boundary must be computed on the SAME clock as created_at:
    // the SQLite preview seam stores UTC, so datetime('now', ...) (UTC) matches —
    // never 'localtime' (host-clock drift, review Minor #2);
    // MySQL connections pin time_zone=+05:30 in config/database.php, so
    // CURRENT_TIMESTAMP renders in Asia/Kolkata and CURDATE() matches that day.
    $pdo = kb_pdo();
    if ((string)$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND created_at >= datetime('now','start of day')");
    } else {
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND created_at >= CURDATE()');
    }
    $cntStmt->execute([$reporterId]);
    $todayCount = (int)$cntStmt->fetchColumn();
} catch (Throwable $e) {
    error_log('[KaajBondhu ReportWorkerAPI] daily count: ' . $e->getMessage());
    $todayCount = 0;
}
if ($todayCount >= (int)KB_REPORT_DAILY_LIMIT) {
    kb_json_response(false, 'You have reached today’s report limit (' . (int)KB_REPORT_DAILY_LIMIT . '). Reports are reviewed individually — thank you for helping keep profiles honest.', null, 429);
}

try {
    $stmt = kb_pdo()->prepare(
        'INSERT INTO reports (reporter_id, worker_id, reason, reason_enum, description, status)
         VALUES (?, ?, ?, ?, ?, \'open\')'
    );
    $stmt->execute([$reporterId, $workerId, $reasonRaw, $reasonEnum, $note !== '' ? $note : null]);
    $reportId = (int)kb_pdo()->lastInsertId();
    kb_json_response(
        true,
        'Report received — reference #' . $reportId . '. Our administrators will review it; your identity is never shown to the worker.',
        ['report_id' => $reportId, 'reason_enum' => $reasonEnum],
        201
    );
} catch (Throwable $e) {
    error_log('[KaajBondhu ReportWorkerAPI] ' . $e->getMessage());
    kb_json_response(false, 'Could not submit report right now. Please try again.', null, 500);
}
