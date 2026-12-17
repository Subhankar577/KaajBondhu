<?php
/**
 * KaajBondhu - Job request lifecycle (Phase 5).
 * Single source of truth for the state machine, timeline events and lazy
 * honest transitions (expired / auto-complete). Requires includes/functions.php.
 *
 * States: draft -> submitted -> accepted | declined | expired
 *         accepted -> in_progress -> completed | cancelled
 * Rules:  completed only via resident confirm, or worker confirm + resident
 *         no-response after KB_REQUEST_COMPLETION_DAYS (system-logged, never silent).
 *         expired: submitted + window ended (or no window + KB_REQUEST_EXPIRE_DAYS).
 */
declare(strict_types=1);

const KB_JR_STATUSES = ['draft', 'submitted', 'accepted', 'declined', 'expired', 'in_progress', 'completed', 'cancelled'];

/** Allowed target states per source state (server-side law; nothing else transitions). */
const KB_JR_TRANSITIONS = [
    'draft' => ['submitted'],
    'submitted' => ['accepted', 'declined', 'expired', 'cancelled'],
    'accepted' => ['in_progress', 'cancelled'],
    'in_progress' => ['completed', 'cancelled'],
    'declined' => [],
    'expired' => [],
    'completed' => [],
    'cancelled' => [],
];

const KB_JR_DECLINE_REASONS = ['too_far', 'not_my_trade', 'unavailable', 'other'];
const KB_JR_CANCEL_REASONS = ['no_longer_needed', 'found_someone_else', 'schedule_conflict', 'other'];
const KB_JR_CONTACT_PREFS = ['phone', 'whatsapp', 'either'];

function kb_jr_status_label(string $status): string {
    $map = [
        'draft' => 'jr.draft',
        'submitted' => 'jr.submitted',
        'accepted' => 'jr.accepted',
        'declined' => 'jr.declined',
        'expired' => 'jr.expired',
        'in_progress' => 'jr.in_progress',
        'completed' => 'jr.completed',
        'cancelled' => 'jr.cancelled',
    ];
    return isset($map[$status]) ? __($map[$status]) : ucfirst($status);
}

function kb_jr_status_class(string $status): string {
    return [
        'draft' => 'badge badge-pending',
        'submitted' => 'badge badge-pending',
        'accepted' => 'badge badge-verified',
        'declined' => 'badge badge-demo',
        'expired' => 'badge badge-pending',
        'in_progress' => 'badge badge-verified',
        'completed' => 'badge badge-verified',
        'cancelled' => 'badge badge-demo',
    ][$status] ?? 'badge badge-pending';
}

/** Fetch one request joined with requester + worker labels (never requester phone). */
function kb_jr_get(int $id): ?array {
    try {
        $stmt = kb_pdo()->prepare(
            'SELECT jr.*, u.name AS requester_name, w.user_id AS worker_user_id, w.is_demo AS worker_is_demo,
                    w.verification_status AS worker_verification, w.category_id AS worker_category_id,
                    wu.name AS worker_name, c.category_name, c.slug AS category_slug
             FROM job_requests jr
             JOIN users u ON u.id = jr.requester_user_id
             JOIN workers w ON w.id = jr.worker_id
             JOIN users wu ON wu.id = w.user_id
             LEFT JOIN categories c ON c.id = jr.category_id
             WHERE jr.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        error_log('[KaajBondhu JRFetch] ' . $e->getMessage());
        return null;
    }
}

/** Append-only timeline rows, oldest first. */
function kb_jr_events(int $requestId): array {
    try {
        $stmt = kb_pdo()->prepare(
            'SELECT e.*, u.name AS actor_name FROM job_request_events e
             LEFT JOIN users u ON u.id = e.actor_user_id
             WHERE e.request_id = ? ORDER BY e.id ASC'
        );
        $stmt->execute([$requestId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[KaajBondhu JREvents] ' . $e->getMessage());
        return [];
    }
}

/**
 * Apply a status transition: validates against KB_JR_TRANSITIONS, updates the row
 * (optimistic: only from the expected current status) and appends a timeline event.
 * Returns false when the transition is illegal or the row moved (caller maps to 409).
 */
function kb_jr_transition(array $req, string $to, string $actorRole, ?int $actorUserId, ?string $note = null, array $extra = []): bool {
    $from = (string)$req['status'];
    if (!in_array($to, KB_JR_TRANSITIONS[$from] ?? [], true)) return false;
    $pdo = kb_pdo();
    try {
        $pdo->beginTransaction();
        $sets = ['status = ?'];
        $params = [$to];
        foreach ($extra as $col => $val) {
            if (!preg_match('/^[a-z_]+$/', (string)$col)) continue; // allowlist columns only
            $sets[] = "$col = ?";
            $params[] = $val;
        }
        $params[] = (int)$req['id'];
        $params[] = $from; // optimistic: still in the state we validated against
        $upd = $pdo->prepare('UPDATE job_requests SET ' . implode(', ', $sets) . ' WHERE id = ? AND status = ?');
        $upd->execute($params);
        if ($upd->rowCount() !== 1) { $pdo->rollBack(); return false; }
        $pdo->prepare('INSERT INTO job_request_events (request_id, actor_user_id, actor_role, event, note) VALUES (?, ?, ?, ?, ?)')
            ->execute([(int)$req['id'], $actorUserId, $actorRole, $to === 'in_progress' ? 'started' : $to, $note]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('[KaajBondhu JRTransition] ' . $e->getMessage());
        return false;
    }
}

/** Append a non-status timeline event (reply, override_used, completion confirm...). */
function kb_jr_add_event(int $requestId, string $actorRole, ?int $actorUserId, string $event, ?string $note = null): bool {
    try {
        kb_pdo()->prepare('INSERT INTO job_request_events (request_id, actor_user_id, actor_role, event, note) VALUES (?, ?, ?, ?, ?)')
            ->execute([$requestId, $actorUserId, $actorRole, $event, $note]);
        return true;
    } catch (Throwable $e) {
        error_log('[KaajBondhu JREvent] ' . $e->getMessage());
        return false;
    }
}

function kb_jr_has_event(int $requestId, string $event): bool {
    try {
        $stmt = kb_pdo()->prepare('SELECT 1 FROM job_request_events WHERE request_id = ? AND event = ? LIMIT 1');
        $stmt->execute([$requestId, $event]);
        return (bool)$stmt->fetch();
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Lazy honest transitions for the viewer's requests (or global for admin overview):
 *  - submitted + window ended / too old  -> expired (system event "no response")
 *  - in_progress + worker confirmed + resident silent N days -> completed (system event)
 * Idempotent: only touches rows still in the source state. Bounded (LIMIT 50).
 */
function kb_jr_lazy_transitions(?int $userId, ?int $workerId, bool $global = false): int {
    $changed = 0;
    try {
        $pdo = kb_pdo();
        $today = kb_today();
        $expireBefore = date('Y-m-d', strtotime('-' . KB_REQUEST_EXPIRE_DAYS . ' days'));

        $scope = $global ? '1=1' : '(requester_user_id = ? OR worker_id = ?)';
        $scopeParams = $global ? [] : [$userId ?? 0, $workerId ?? 0];
        if ($global || $userId || $workerId) {
            $cand = $pdo->prepare(
                "SELECT id, preferred_date_end, created_at FROM job_requests
                 WHERE status = 'submitted' AND $scope
                   AND ((preferred_date_end IS NOT NULL AND preferred_date_end < ?)
                     OR (preferred_date_end IS NULL AND created_at < ?))
                 LIMIT 50"
            );
            $cand->execute(array_merge($scopeParams, [$today, $expireBefore]));
            foreach ($cand->fetchAll() as $row) {
                $req = kb_jr_get((int)$row['id']);
                if ($req && kb_jr_transition($req, 'expired', 'system', null, 'No response before the request window closed.')) {
                    $changed++;
                }
            }
        }

        if ($global || $userId || $workerId) {
            $ac = $pdo->prepare(
                "SELECT id FROM job_requests
                 WHERE status = 'in_progress' AND worker_completed_at IS NOT NULL
                   AND worker_completed_at < ? AND $scope
                 LIMIT 50"
            );
            $ac->execute(array_merge([date('Y-m-d H:i:s', strtotime('-' . KB_REQUEST_COMPLETION_DAYS . ' days'))], $scopeParams));
            foreach ($ac->fetchAll() as $row) {
                $req = kb_jr_get((int)$row['id']);
                if ($req && kb_jr_transition($req, 'completed', 'system', null,
                    'Worker confirmed completion; resident did not respond within ' . KB_REQUEST_COMPLETION_DAYS . ' days.')) {
                    $changed++;
                }
            }
        }
    } catch (Throwable $e) {
        error_log('[KaajBondhu JRLazy] ' . $e->getMessage());
    }
    return $changed;
}

function kb_jr_event_label(string $event): string {
    return [
        'created' => 'Request created',
        'submitted' => 'Sent to worker',
        'accepted' => 'Accepted by worker',
        'declined' => 'Declined by worker',
        'expired' => 'Expired — no response',
        'started' => 'Work started',
        'completion_confirmed_worker' => 'Worker confirmed completion',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'reply' => 'Worker reply',
        'override_used' => 'Availability override used',
        'auto_completed' => 'Auto-completed',
    ][$event] ?? ucfirst(str_replace('_', ' ', $event));
}

function kb_jr_actor_label(string $role, ?string $name): string {
    if ($role === 'system') return 'System';
    if ($role === 'worker') return $name ? 'Worker: ' . $name : 'Worker';
    return $name ? 'You: ' . $name : 'You';
}

/** Public summary of one request for JSON responses (never includes phone/email). */
function kb_jr_safe(array $req): array {
    return [
        'id' => (int)$req['id'],
        'status' => (string)$req['status'],
        'status_label' => kb_jr_status_label((string)$req['status']),
        'worker_id' => (int)$req['worker_id'],
        'worker_name' => (string)($req['worker_name'] ?? ''),
        'worker_is_demo' => !empty($req['worker_is_demo']),
        'category' => (string)($req['category_name'] ?? ''),
        'description' => (string)$req['description'],
        'preferred_date_start' => $req['preferred_date_start'],
        'preferred_date_end' => $req['preferred_date_end'],
        'locality' => $req['locality'],
        'contact_preference' => (string)$req['contact_preference'],
        'agreed_date' => $req['agreed_date'],
        'agreed_note' => $req['agreed_note'],
        'decline_reason' => $req['decline_reason'],
        'cancelled_by' => $req['cancelled_by'],
        'cancel_reason' => $req['cancel_reason'],
        'worker_completed_at' => $req['worker_completed_at'],
        'requester_hidden' => (int)($req['requester_hidden'] ?? 0),
        'created_at' => $req['created_at'],
        'updated_at' => $req['updated_at'],
        // Explicitly NO requester mobile / email / any contact channel here.
    ];
}
