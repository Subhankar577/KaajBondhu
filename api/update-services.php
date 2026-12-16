<?php
/**
 * KaajBondhu - Update Additional Services API (api/update-services.php)
 * Phase 3.1: worker manages MULTIPLE services. Session worker + CSRF only;
 * every row validated against the real categories table (never free-assigns slugs).
 * Replaces only the worker's additional (non-primary) rows; the primary row and
 * legacy workers.category_id are managed by the primary-category form via
 * kb_sync_worker_primary_service() — search keeps working on the primary column.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

$user = kb_current_user();
if (!$user) {
    kb_json_response(false, 'Authentication required.', null, 401);
}
if ($user['role'] !== 'worker') {
    kb_json_response(false, 'Only registered worker accounts can manage services.', null, 403);
}

$worker = kb_get_worker_by_user_id((int)$user['id']);
if (!$worker) {
    kb_json_response(false, 'Worker profile not found.', null, 404);
}
$workerId = (int)$worker['id'];
$primaryCatId = (int)($worker['category_id'] ?? 0);
$pdo = kb_pdo();

// Payload: services = JSON array of {category_id, other_label}
$raw = (string)($input['services'] ?? '');
$decoded = json_decode($raw, true);
if (!is_array($decoded)) {
    kb_json_response(false, 'Invalid services payload.', null, 422);
}
if (count($decoded) > 10) {
    kb_json_response(false, 'You can list at most 10 services.', null, 422);
}

$catStmt = $pdo->query('SELECT id, slug FROM categories WHERE status = \'active\'');
$validCats = [];
foreach ($catStmt->fetchAll() as $c) {
    $validCats[(int)$c['id']] = (string)$c['slug'];
}

$errors = [];
$clean = [];
$seen = [];
foreach (array_values($decoded) as $i => $row) {
    $catId = isset($row['category_id']) && ctype_digit((string)$row['category_id']) ? (int)$row['category_id'] : 0;
    $other = kb_clean((string)($row['other_label'] ?? ''), 120);
    if ($catId <= 0 || !isset($validCats[$catId])) {
        $errors[] = 'Row ' . ($i + 1) . ': please choose a valid service category.';
        continue;
    }
    if ($catId === $primaryCatId) {
        $errors[] = 'Row ' . ($i + 1) . ': that is already your primary category.';
        continue;
    }
    if ($validCats[$catId] === 'other' && $other === '') {
        $errors[] = 'Row ' . ($i + 1) . ': please describe the service under Other Services.';
        continue;
    }
    if (isset($seen[$catId])) {
        continue; // silently drop duplicates of the same category
    }
    $seen[$catId] = true;
    $clean[] = ['category_id' => $catId, 'other_label' => $validCats[$catId] === 'other' ? $other : null];
}

if (!empty($errors)) {
    kb_json_response(false, implode(' ', $errors), ['errors' => $errors], 422);
}

try {
    $pdo->beginTransaction();
    // Replace ONLY additional rows (is_primary = 0); never the primary, never other workers' rows.
    $pdo->prepare('DELETE FROM worker_services WHERE worker_id = ? AND is_primary = 0')->execute([$workerId]);
    $ins = $pdo->prepare('INSERT INTO worker_services (worker_id, category_id, other_label, is_primary, sort_order) VALUES (?, ?, ?, 0, ?)');
    foreach ($clean as $i => $row) {
        $ins->execute([$workerId, $row['category_id'], $row['other_label'], $i + 1]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[KaajBondhu UpdateServices] ' . $e->getMessage());
    kb_json_response(false, 'Could not save services. Please try again.', null, 500);
}

$services = [];
foreach (kb_worker_services($workerId) as $s) {
    $services[] = [
        'category_id' => (int)$s['category_id'],
        'category_name' => (string)($s['category_name'] ?? 'Other Services'),
        'other_label' => $s['other_label'],
        'is_primary' => (int)$s['is_primary'],
    ];
}
kb_json_response(true, 'Services updated.', ['services' => $services]);
