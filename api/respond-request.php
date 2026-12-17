<?php
/**
 * KaajBondhu - Worker Respond API (api/respond-request.php)
 * Phase 5.2/5.3: worker-side actions on OWN requests only.
 * actions: accept | decline | reply | start | completion_confirm | cancel
 * Every mutation: worker session + CSRF + ownership + allowlisted enums +
 * KB_JR_TRANSITIONS state law + append-only timeline event.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/job-requests.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

$user = kb_current_user();
if (!$user) {
    kb_json_response(false, 'Authentication required.', null, 401);
}
if ($user['role'] !== 'worker') {
    kb_json_response(false, 'Only worker accounts can respond to requests.', null, 403);
}
$worker = kb_get_worker_by_user_id((int)$user['id']);
if (!$worker) {
    kb_json_response(false, 'Worker profile not found.', null, 404);
}
$myWorkerId = (int)$worker['id'];

$action = (string)($input['action'] ?? '');
$reqId = isset($input['request_id']) && ctype_digit((string)$input['request_id']) ? (int)$input['request_id'] : 0;
if ($reqId <= 0 || !in_array($action, ['accept', 'decline', 'reply', 'start', 'completion_confirm', 'cancel'], true)) {
    kb_json_response(false, 'Invalid request or action.', null, 422);
}

$req = kb_jr_get($reqId);
// Not-found for anything we do not own (no existence leaking across workers).
if (!$req || (int)$req['worker_id'] !== $myWorkerId) {
    kb_json_response(false, 'Request not found.', null, 404);
}

$actorId = (int)$user['id'];

switch ($action) {
    case 'accept': {
        if ((string)$req['status'] !== 'submitted') {
            kb_json_response(false, 'Only a submitted request can be accepted.', null, 409);
        }
        $agreedDate = trim((string)($input['agreed_date'] ?? ''));
        $overrideNote = kb_clean((string)($input['override_note'] ?? ''), 250);
        $extra = [];
        $note = null;
        $usedOverride = false;
        if ($agreedDate !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $agreedDate) || $agreedDate < kb_today()) {
                kb_json_response(false, 'Please choose a valid agreed date (today or later).', null, 422);
            }
            $av = kb_pdo()->prepare("SELECT status FROM availability WHERE worker_id = ? AND available_date = ? LIMIT 1");
            $av->execute([$myWorkerId, $agreedDate]);
            $row = $av->fetch();
            $matches = $row && in_array((string)$row['status'], ['available', 'partial'], true);
            if (!$matches && mb_strlen($overrideNote) < 10) {
                kb_json_response(false, 'That date is not in your published availability. Add a short override note (at least 10 characters) to accept anyway — it will be logged.', null, 422);
            }
            $extra['agreed_date'] = $agreedDate;
            if (!$matches) {
                $usedOverride = true;
                $extra['agreed_note'] = $overrideNote;
                $note = 'Accepted outside published availability: ' . $overrideNote;
            } elseif ($overrideNote !== '') {
                $extra['agreed_note'] = $overrideNote;
                $note = $overrideNote;
            }
        }
        $ok = kb_jr_transition($req, 'accepted', 'worker', $actorId, $note, $extra);
        if (!$ok) kb_json_response(false, 'This request already moved to another state. Please refresh.', null, 409);
        if ($usedOverride) {
            kb_jr_add_event($reqId, 'worker', $actorId, 'override_used', 'Availability override used for ' . $agreedDate . '.');
        }
        kb_json_response(true, 'Request accepted.', ['status' => 'accepted', 'agreed_date' => $extra['agreed_date'] ?? $req['agreed_date']]);
    }

    case 'decline': {
        if ((string)$req['status'] !== 'submitted') {
            kb_json_response(false, 'Only a submitted request can be declined.', null, 409);
        }
        $reason = (string)($input['decline_reason'] ?? '');
        if (!in_array($reason, KB_JR_DECLINE_REASONS, true)) {
            kb_json_response(false, 'Please choose a decline reason.', null, 422);
        }
        $ok = kb_jr_transition($req, 'declined', 'worker', $actorId, null, ['decline_reason' => $reason]);
        if (!$ok) kb_json_response(false, 'This request already moved to another state. Please refresh.', null, 409);
        kb_json_response(true, 'Request declined.', ['status' => 'declined']);
    }

    case 'reply': {
        $status = (string)$req['status'];
        if (!in_array($status, ['submitted', 'accepted'], true)) {
            kb_json_response(false, 'Replies are only possible before work starts.', null, 409);
        }
        if (kb_jr_has_event($reqId, 'reply')) {
            kb_json_response(false, 'You have already sent your one reply to this request.', null, 409);
        }
        $body = kb_clean((string)($input['body'] ?? ''), 500);
        if (mb_strlen($body) < 10) {
            kb_json_response(false, 'Please write a reply of at least 10 characters (one bounded reply, not a chat).', null, 422);
        }
        if (!kb_jr_add_event($reqId, 'worker', $actorId, 'reply', $body)) {
            kb_json_response(false, 'Could not save your reply.', null, 500);
        }
        kb_json_response(true, 'Reply sent to the resident.');
    }

    case 'start': {
        $ok = kb_jr_transition($req, 'in_progress', 'worker', $actorId, 'Worker started the work.');
        if (!$ok) kb_json_response(false, 'Only an accepted request can be started.', null, 409);
        kb_json_response(true, 'Work marked as started.', ['status' => 'in_progress']);
    }

    case 'completion_confirm': {
        if ((string)$req['status'] !== 'in_progress') {
            kb_json_response(false, 'Only work in progress can be confirmed as done.', null, 409);
        }
        if ($req['worker_completed_at']) {
            kb_json_response(false, 'You already confirmed completion for this request.', null, 409);
        }
        // Status stays in_progress; the flag + event are the honest record (no silent completion).
        try {
            $upd = kb_pdo()->prepare('UPDATE job_requests SET worker_completed_at = ? WHERE id = ? AND status = ? AND worker_completed_at IS NULL');
            $upd->execute([date('Y-m-d H:i:s'), $reqId, 'in_progress']);
            if ($upd->rowCount() !== 1) {
                kb_json_response(false, 'This request already moved to another state. Please refresh.', null, 409);
            }
            kb_jr_add_event($reqId, 'worker', $actorId, 'completion_confirmed_worker', 'Worker confirmed the work is done — awaiting resident confirmation.');
        } catch (Throwable $e) {
            error_log('[KaajBondhu JRComplete] ' . $e->getMessage());
            kb_json_response(false, 'Could not update the request.', null, 500);
        }
        kb_json_response(true, 'Completion confirmed — the resident can now confirm and close the request.', ['status' => 'in_progress']);
    }

    case 'cancel': {
        $status = (string)$req['status'];
        if (!in_array($status, ['accepted', 'in_progress'], true)) {
            kb_json_response(false, 'Only an accepted or in-progress request can be cancelled by the worker.', null, 409);
        }
        $reason = (string)($input['cancel_reason'] ?? '');
        if (!in_array($reason, KB_JR_CANCEL_REASONS, true)) {
            kb_json_response(false, 'Please choose a cancellation reason.', null, 422);
        }
        $ok = kb_jr_transition($req, 'cancelled', 'worker', $actorId, null, ['cancelled_by' => 'worker', 'cancel_reason' => $reason]);
        if (!$ok) kb_json_response(false, 'This request already moved to another state. Please refresh.', null, 409);
        kb_json_response(true, 'Request cancelled.', ['status' => 'cancelled']);
    }

    default:
        kb_json_response(false, 'Unknown action.', null, 422);
}
