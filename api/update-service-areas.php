<?php
/**
 * KaajBondhu - Update Service Areas API (api/update-service-areas.php)
 * Phase 3.2: worker declares WHERE they serve without exposing their home address.
 * Public output goes through kb_service_area_labels() — aggregated labels only,
 * never coordinates, street addresses or the worker's private location columns.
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
    kb_json_response(false, 'Only registered worker accounts can manage service areas.', null, 403);
}

$worker = kb_get_worker_by_user_id((int)$user['id']);
if (!$worker) {
    kb_json_response(false, 'Worker profile not found.', null, 404);
}
$workerId = (int)$worker['id'];
$pdo = kb_pdo();

// Payload: areas = JSON array of {area_type, value, radius_km}
$raw = (string)($input['areas'] ?? '');
$decoded = json_decode($raw, true);
if (!is_array($decoded)) {
    kb_json_response(false, 'Invalid service areas payload.', null, 422);
}
if (count($decoded) > 8) {
    kb_json_response(false, 'You can list at most 8 service areas.', null, 422);
}

$allowedTypes = ['village', 'town', 'block', 'district', 'pin'];
$errors = [];
$clean = [];
$seen = [];
foreach (array_values($decoded) as $i => $row) {
    $type = trim((string)($row['area_type'] ?? ''));
    $value = trim((string)($row['value'] ?? ''));
    $radiusRaw = $row['radius_km'] ?? null;

    if (!in_array($type, $allowedTypes, true)) {
        $errors[] = 'Row ' . ($i + 1) . ': invalid area type.';
        continue;
    }
    $value = kb_clean($value, 120);
    if ($value === '' || mb_strlen($value) < 2) {
        $errors[] = 'Row ' . ($i + 1) . ': please enter an area name.';
        continue;
    }
    if ($type === 'pin' && !kb_valid_pin($value)) {
        $errors[] = 'Row ' . ($i + 1) . ': please enter a valid 6-digit PIN code.';
        continue;
    }
    $radius = null;
    if ($radiusRaw !== null && $radiusRaw !== '') {
        if (!is_numeric($radiusRaw) || (int)$radiusRaw < 1 || (int)$radiusRaw > 50) {
            $errors[] = 'Row ' . ($i + 1) . ': radius must be between 1 and 50 km.';
            continue;
        }
        $radius = (int)$radiusRaw;
    }
    $key = $type . '|' . strtolower($value);
    if (isset($seen[$key])) continue;
    $seen[$key] = true;
    $clean[] = ['area_type' => $type, 'value' => $value, 'radius_km' => $radius];
}

if (!empty($errors)) {
    kb_json_response(false, implode(' ', $errors), ['errors' => $errors], 422);
}
if ($clean === []) {
    kb_json_response(false, 'Please add at least one service area, or leave the list empty to clear it.', null, 422);
}

try {
    $pdo->beginTransaction();
    // Replace ONLY this session worker's area rows.
    $pdo->prepare('DELETE FROM worker_service_areas WHERE worker_id = ?')->execute([$workerId]);
    $ins = $pdo->prepare('INSERT INTO worker_service_areas (worker_id, area_type, value, radius_km) VALUES (?, ?, ?, ?)');
    foreach ($clean as $row) {
        $ins->execute([$workerId, $row['area_type'], $row['value'], $row['radius_km']]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[KaajBondhu UpdateAreas] ' . $e->getMessage());
    kb_json_response(false, 'Could not save service areas. Please try again.', null, 500);
}

$areas = [];
foreach (kb_worker_service_areas($workerId) as $a) {
    $areas[] = ['area_type' => $a['area_type'], 'value' => $a['value'], 'radius_km' => $a['radius_km'] !== null ? (int)$a['radius_km'] : null];
}
kb_json_response(true, 'Service areas updated.', ['areas' => $areas, 'labels' => kb_service_area_labels($areas)]);
