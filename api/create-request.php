<?php
/**
 * KaajBondhu - Create Job Request API (api/create-request.php)
 * Phase 5.1: resident submits a structured request (or saves a draft).
 * Session resident + CSRF + rate limit + server-side dedupe window.
 * Guests get an honest 401 (UI shows a sign-in gate — no silent anonymous spam).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/job-requests.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

$user = kb_current_user();
if (!$user) {
    kb_json_response(false, 'Please sign in to send a request to a worker.', null, 401);
}
if ($user['role'] !== 'user') {
    kb_json_response(false, 'Only resident accounts can send job requests.', null, 403);
}
if (!kb_rate_limit_check('job_request', 15, 3600)) {
    kb_json_response(false, 'You have reached the hourly request limit. Please try again later.', null, 429);
}

$workerId = isset($input['worker_id']) && ctype_digit((string)$input['worker_id']) ? (int)$input['worker_id'] : 0;
$mode = ($input['mode'] ?? 'submit') === 'draft' ? 'draft' : 'submit';
$description = kb_clean((string)($input['description'] ?? ''), 1000);
$locality = kb_clean((string)($input['locality'] ?? ''), 120);
$contactPrefRaw = (string)($input['contact_preference'] ?? 'either');
$contactPref = in_array($contactPrefRaw, KB_JR_CONTACT_PREFS, true) ? $contactPrefRaw : 'either';
$dateStart = trim((string)($input['date_start'] ?? ''));
$dateEnd = trim((string)($input['date_end'] ?? ''));
$catRaw = $input['category_id'] ?? '';

$errors = [];
if (mb_strlen($description) < 10) $errors[] = 'Please describe the work in at least 10 characters.';
if ($dateStart !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStart)) $errors[] = 'Invalid start date.';
if ($dateEnd !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateEnd)) $errors[] = 'Invalid end date.';
if ($dateStart !== '' && $dateStart < kb_today()) $errors[] = 'Start date cannot be in the past.';
if ($dateStart !== '' && $dateEnd !== '' && $dateEnd < $dateStart) $errors[] = 'End date must be on or after the start date.';
if ($dateEnd !== '' && $dateEnd > date('Y-m-d', strtotime('+90 days'))) $errors[] = 'Date window cannot be more than 90 days ahead.';
if ($locality !== '' && preg_match('/-?\d{1,3}\.\d{4,}/', $locality)) $errors[] = 'Please give a broad area or PIN — exact coordinates are not accepted.';

$worker = $workerId > 0 ? kb_get_worker_by_id($workerId) : null;
if (!$worker) $errors[] = 'Worker profile not found.';
if ($worker && (int)$worker['user_id'] === (int)$user['id']) $errors[] = 'You cannot send a request to your own profile.';
if ($worker && $worker['contact_visibility'] === 'hidden') $errors[] = 'This worker is not accepting requests right now.';
if ($worker && $worker['verification_status'] === 'rejected') $errors[] = 'This worker profile is not active.';

$categoryId = null;
if ($catRaw !== '' && ctype_digit((string)$catRaw)) {
    $catRow = kb_category_by_id((int)$catRaw);
    if (!$catRow) $errors[] = 'Please choose a valid service category.';
    else $categoryId = (int)$catRow['id'];
} elseif ($worker && (int)($worker['category_id'] ?? 0) > 0) {
    $categoryId = (int)$worker['category_id']; // prefilled from profile
}

if (!empty($errors)) {
    kb_json_response(false, implode(' ', $errors), ['errors' => $errors], 422);
}

// Duplicate guard: one open request per (resident, worker).
try {
    $dup = kb_pdo()->prepare(
        "SELECT id FROM job_requests
         WHERE requester_user_id = ? AND worker_id = ?
           AND status IN ('submitted','accepted','in_progress') LIMIT 1"
    );
    $dup->execute([(int)$user['id'], $workerId]);
    $existing = $dup->fetch();
    if ($existing) {
        kb_json_response(false, 'You already have an open request with this worker.', ['request_id' => (int)$existing['id']], 409);
    }

    $pdo = kb_pdo();
    $pdo->beginTransaction();
    $ins = $pdo->prepare(
        'INSERT INTO job_requests (requester_user_id, worker_id, category_id, description, preferred_date_start, preferred_date_end,
                                   locality, contact_preference, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        (int)$user['id'], $workerId, $categoryId, $description,
        $dateStart !== '' ? $dateStart : null,
        $dateEnd !== '' ? $dateEnd : null,
        $locality !== '' ? $locality : null,
        $contactPref,
        $mode === 'draft' ? 'draft' : 'submitted',
    ]);
    $reqId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO job_request_events (request_id, actor_user_id, actor_role, event, note) VALUES (?, ?, ?, ?, ?)')
        ->execute([$reqId, (int)$user['id'], 'resident', 'created', null]);
    if ($mode === 'submit') {
        $pdo->prepare('INSERT INTO job_request_events (request_id, actor_user_id, actor_role, event, note) VALUES (?, ?, ?, ?, ?)')
            ->execute([$reqId, (int)$user['id'], 'resident', 'submitted', null]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('[KaajBondhu CreateRequest] ' . $e->getMessage());
    kb_json_response(false, 'Could not create your request. Please try again.', null, 500);
}

// Honest availability hint when a date window is given (never blocks; worker may override).
$availHint = null;
if ($dateStart !== '' && $dateEnd !== '') {
    try {
        $av = kb_pdo()->prepare(
            "SELECT 1 FROM availability WHERE worker_id = ? AND available_date BETWEEN ? AND ?
               AND status IN ('available','partial') LIMIT 1"
        );
        $av->execute([$workerId, $dateStart, $dateEnd]);
        $availHint = (bool)$av->fetch();
    } catch (Throwable $e) {
        $availHint = null;
    }
}

kb_json_response(true,
    $mode === 'draft' ? 'Draft saved. You can send it when ready.' : 'Your request has been sent to the worker.',
    [
        'id' => $reqId,
        'status' => $mode === 'draft' ? 'draft' : 'submitted',
        'availability_in_window' => $availHint,
        'redirect' => kb_url('user/request-detail.php?id=' . $reqId),
    ],
    201
);
