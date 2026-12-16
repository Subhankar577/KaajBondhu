<?php
/**
 * KaajBondhu - Search Workers API (api/search-workers.php)
 * Rule-based database search; never exposes private phone numbers or credentials.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (!in_array($method, ['GET', 'POST'], true)) {
    kb_json_response(false, 'Method not allowed.', null, 405);
}

$src = $method === 'POST' ? kb_request_input() : $_GET;

$filters = [
    'q' => kb_clean((string)($src['q'] ?? ''), 120),
    'category' => kb_clean((string)($src['category'] ?? ''), 80),
    'location' => kb_clean((string)($src['location'] ?? ''), 120),
    'village' => kb_clean((string)($src['village'] ?? ''), 120),
    'town' => kb_clean((string)($src['town'] ?? ''), 120),
    'block' => kb_clean((string)($src['block'] ?? ''), 120),
    'district' => kb_clean((string)($src['district'] ?? ''), 120),
    'state' => kb_clean((string)($src['state'] ?? ''), 120),
    'pin_code' => kb_clean((string)($src['pin_code'] ?? ''), 10),
    'date' => kb_clean((string)($src['date'] ?? ''), 10),
    'time' => kb_clean((string)($src['time'] ?? ''), 5),
    'min_wage' => $src['min_wage'] ?? '',
    'max_wage' => $src['max_wage'] ?? '',
    'min_experience' => $src['min_experience'] ?? '',
    'available_only' => !empty($src['available_only']) ? '1' : '',
    // Phase 4.1: sort allowlist is enforced inside kb_search_workers (unknown -> relevance).
    'sort' => kb_clean((string)($src['sort'] ?? ''), 20),
];

// Phase 4.2: coordinates are accepted from POST bodies ONLY (never query strings/URLs —
// URLs end up in browser history and server access logs; this request stays ephemeral).
if ($method === 'POST') {
    $lat = $src['lat'] ?? null;
    $lng = $src['lng'] ?? null;
    $radius = $src['radius_km'] ?? null;
    if (is_numeric($lat) && is_numeric($lng) && is_numeric($radius)) {
        $filters['lat'] = (float)$lat;
        $filters['lng'] = (float)$lng;
        $filters['radius_km'] = (int)$radius;
    }
}

if ($filters['pin_code'] !== '' && !kb_valid_pin($filters['pin_code'])) {
    kb_json_response(false, 'Please enter a valid 6-digit Indian PIN code.', null, 422);
}

$page = isset($src['page']) && ctype_digit((string)$src['page']) ? max(1, (int)$src['page']) : 1;

try {
    $res = kb_search_workers($filters, $page, KB_ITEMS_PER_PAGE);
    $user = kb_current_user();
    if ($user) {
        kb_record_search_history((int)$user['id'], $filters); // GPS keys stripped inside (search_history hygiene)
    }

    $geoNotes = [
        'off' => null,
        'applied' => 'Location shared for this search only — never saved. Showing workers within ' . (int)($res['geo_radius'] ?? 0) . ' km (workers without location data are hidden in this view).',
        'unavailable' => "No workers share location data yet — showing manual search results. Use area or PIN filters instead.",
        'empty' => 'No workers within ' . (int)($res['geo_radius'] ?? 0) . ' km of your location. Widen the radius or clear location to search manually.',
    ];

    $safeWorkers = [];
    foreach ($res['workers'] as $w) {
        $catLabel = $w['category_name'] ?? 'General Services';
        if (($w['category_slug'] ?? '') === 'other' && !empty($w['other_category'])) {
            $catLabel .= ' (' . $w['other_category'] . ')';
        }
        $wage = $w['avail_wage'] ?? ($w['daily_wage'] ?? null);
        $lastUpd = $w['avail_updated_at'] ?? ($w['updated_at'] ?? null);
        $safeWorkers[] = [
            'id' => (int)$w['id'],
            'user_name' => $w['user_name'],
            'category_slug' => $w['category_slug'],
            'category_label' => $catLabel,
            'photo_url' => kb_worker_photo_url($w['profile_photo'] ?? null),
            'village' => $w['village'],
            'town' => $w['town'],
            'block' => $w['block'],
            'district' => $w['district'],
            'state' => $w['state'],
            'pin_code' => $w['pin_code'],
            'location_label' => kb_location_label($w),
            'experience' => (int)($w['experience'] ?? 0),
            'daily_wage' => $wage !== null ? (float)$wage : null,
            'wage_formatted' => kb_format_wage($wage),
            'verification_status' => !empty($w['is_demo']) ? 'pending' : $w['verification_status'],
            'is_demo' => (int)($w['is_demo'] ?? 0),
            'avail_status' => $w['avail_status'] ?? null,
            'avail_date' => $w['avail_date'] ?? null,
            'avail_date_formatted' => !empty($w['avail_date']) ? kb_format_date($w['avail_date']) : null,
            'start_time' => $w['start_time'] ?? null,
            'end_time' => $w['end_time'] ?? null,
            'last_updated_formatted' => $lastUpd ? kb_format_datetime($lastUpd) : null,
            // Phase 4.3/4.2: fixed-enum reasons (server-computed) + coarse distance only — never coordinates.
            'reasons' => array_values(array_intersect(
                (array)($w['reasons'] ?? []),
                ['Exact category', 'Available on your date', 'Near your PIN', 'Matches wage range', 'Verified']
            )),
            'distance_km' => isset($w['distance_km']) && $w['distance_km'] !== null ? (int)$w['distance_km'] : null,
            'distance_label' => $w['distance_label'] ?? null,
        ];
    }

    kb_json_response(true, 'Workers fetched successfully.', [
        'workers' => $safeWorkers,
        'total' => $res['total'],
        'page' => $res['page'],
        'per_page' => $res['per_page'],
        'total_pages' => $res['total_pages'],
        'target_date' => $res['target_date'],
        'sort' => $res['sort'],
        'sort_label' => $res['sort_label'],
        'geo_status' => $res['geo_status'],
        'geo_radius' => $res['geo_radius'],
        'geo_note' => $geoNotes[$res['geo_status']] ?? null,
    ]);
} catch (Throwable $e) {
    error_log('[KaajBondhu SearchAPI] ' . $e->getMessage());
    kb_json_response(false, 'Unable to search workers right now. Please try again.', null, 500);
}
