<?php
/**
 * KaajBondhu - Resident Request Status API (api/update-request-status.php)
 * Phase 5.3/5.4: resident-side actions on OWN requests only.
 * actions: submit (draft->submitted) | cancel | confirm_complete | hide | delete_draft
 * Admin is read-only here (moderation powers arrive in Phase 6).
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
if ($user['role'] !== 'user') {
    kb_json_response(false, 'Only the resident who created a request can manage it.', null, 403);
}

$action = (string)($input['action'] ?? '');
$reqId = isset($input['request_id']) && ctype_digit((string)$input['request_id']) ? (int)$input['request_id'] : 0;
$allowed = ['submit', 'cancel', 'confirm_complete', 'hide', 'delete_draft'];
if ($reqId <= 0 || !in_array($action, $allowed, true)) {
    kb_json_response(false, 'Invalid request or action.', null, 422);
}

$req = kb_jr_get($reqId);
if (!$req || (int)$req['requester_user_id'] !== (int)$user['id']) {
    kb_json_response(false, 'Request not found.', null, 404);
}

$actorId = (int)$user['id'];

switch ($action) {
    case 'submit': {
        if ((string)$req['status'] !== 'draft') {
            kb_json_response(false, 'Only a draft can be sent.', null, 409);
        }
        $ok = kb_jr_transition($req, 'submitted', 'resident', $actorId, null);
        if (!$ok) kb_json_response(false, 'This request already moved to another state. Please refresh.', null, 409);
        kb_json_response(true, 'Your request has been sent to the worker.', ['status' => 'submitted']);
    }

    case 'cancel': {
        $status = (string)$req['status'];
        if (!in_array($status, ['submitted', 'accepted', 'in_progress'], true)) {
            kb_json_response(false, 'This request can no longer be cancelled.', null, 409);
        }
        $reason = (string)($input['cancel_reason'] ?? '');
        if (!in_array($reason, KB_JR_CANCEL_REASONS, true)) {
            kb_json_response(false, 'Please choose a cancellation reason.', null, 422);
        }
        $ok = kb_jr_transition($req, 'cancelled', 'resident', $actorId, null, ['cancelled_by' => 'resident', 'cancel_reason' => $reason]);
        if (!$ok) kb_json_response(false, 'This request already moved to another state. Please refresh.', null, 409);
        kb_json_response(true, 'Request cancelled.', ['status' => 'cancelled']);
    }

    case 'confirm_complete': {
        $status = (string)$req['status'];
        if (!in_array($status, ['accepted', 'in_progress'], true)) {
            kb_json_response(false, 'This request cannot be marked completed from its current state.', null, 409);
        }
        $note = !empty($req['worker_completed_at'])
            ? 'Resident confirmed completion.'
            : 'Resident confirmed the work is complete.';
        $ok = kb_jr_transition($req, 'completed', 'resident', $actorId, $note);
        if (!$ok) kb_json_response(false, 'This request already moved to another state. Please refresh.', null, 409);
        kb_json_response(true, 'Request marked completed.', ['status' => 'completed']);
    }

    case 'hide': {
        try {
            $upd = kb_pdo()->prepare('UPDATE job_requests SET requester_hidden = 1 WHERE id = ? AND requester_user_id = ?');
            $upd->execute([$reqId, $actorId]);
        } catch (Throwable $e) {
            error_log('[KaajBondhu JRHide] ' . $e->getMessage());
            kb_json_response(false, 'Could not hide this request.', null, 500);
        }
        kb_json_response(true, 'Request hidden from your list (kept for records).', ['requester_hidden' => 1]);
    }

    case 'delete_draft': {
        if ((string)$req['status'] !== 'draft') {
            kb_json_response(false, 'Only unsent drafts can be deleted.', null, 409);
        }
        try {
            // Hard delete: drafts were never part of the record; events cascade via FK.
            kb_pdo()->prepare('DELETE FROM job_requests WHERE id = ? AND requester_user_id = ? AND status = ?')
                ->execute([$reqId, $actorId, 'draft']);
        } catch (Throwable $e) {
            error_log('[KaajBondhu JRDeleteDraft] ' . $e->getMessage());
            kb_json_response(false, 'Could not delete the draft.', null, 500);
        }
        kb_json_response(true, 'Draft deleted.', ['redirect' => kb_url('user/requests.php')]);
    }

    default:
        kb_json_response(false, 'Unknown action.', null, 422);
}
