<?php
/**
 * KaajBondhu - Shared helper functions
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/i18n.php';

function kb_get_categories(bool $activeOnly = true): array {
    static $cache = null;
    if ($cache !== null && $activeOnly) return $cache;
    try {
        $sql = 'SELECT id, category_name, slug, description, status FROM categories';
        if ($activeOnly) $sql .= " WHERE status = 'active'";
        $sql .= ' ORDER BY CASE WHEN slug = \'other\' THEN 1 ELSE 0 END, category_name ASC';
        $rows = kb_pdo()->query($sql)->fetchAll();
        if ($activeOnly) $cache = $rows;
        return $rows;
    } catch (Throwable $e) {
        error_log('[KaajBondhu Categories] ' . $e->getMessage());
        return [];
    }
}

function kb_category_by_slug(string $slug): ?array {
    foreach (kb_get_categories(false) as $c) {
        if ($c['slug'] === $slug) return $c;
    }
    return null;
}

function kb_category_by_id(int $id): ?array {
    foreach (kb_get_categories(false) as $c) {
        if ((int)$c['id'] === $id) return $c;
    }
    return null;
}

function kb_demo_mode_enabled(): bool {
    return kb_setting('demo_mode', '0') === '1';
}

function kb_get_worker_by_id(int $workerId, bool $allowHiddenDemo = false): ?array {
    try {
        $sql = 'SELECT w.*, u.name AS user_name, u.mobile AS user_mobile, u.email AS user_email, u.status AS user_status,
                       c.category_name, c.slug AS category_slug
                FROM workers w
                JOIN users u ON u.id = w.user_id
                LEFT JOIN categories c ON c.id = w.category_id
                WHERE w.id = ? LIMIT 1';
        $stmt = kb_pdo()->prepare($sql);
        $stmt->execute([$workerId]);
        $row = $stmt->fetch();
        if (!$row) return null;
        if (!$allowHiddenDemo && !empty($row['is_demo']) && !kb_demo_mode_enabled()) {
            return null;
        }
        return $row;
    } catch (Throwable $e) {
        error_log('[KaajBondhu Worker] ' . $e->getMessage());
        return null;
    }
}

function kb_get_worker_by_user_id(int $userId): ?array {
    try {
        $stmt = kb_pdo()->prepare(
            'SELECT w.*, c.category_name, c.slug AS category_slug
             FROM workers w LEFT JOIN categories c ON c.id = w.category_id
             WHERE w.user_id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        error_log('[KaajBondhu WorkerByUser] ' . $e->getMessage());
        return null;
    }
}

/** Availability for a worker on a given date (Y-m-d). Null when no record. */
function kb_availability_on(int $workerId, string $date): ?array {
    try {
        $stmt = kb_pdo()->prepare('SELECT * FROM availability WHERE worker_id = ? AND available_date = ? LIMIT 1');
        $stmt->execute([$workerId, $date]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        error_log('[KaajBondhu Availability] ' . $e->getMessage());
        return null;
    }
}

/** Upcoming schedule from today onwards for a worker. */
function kb_worker_upcoming_availability(int $workerId, int $days = 14): array {
    try {
        // Portable date bounds (works on MySQL and the SQLite preview seam).
        $stmt = kb_pdo()->prepare(
            'SELECT * FROM availability
             WHERE worker_id = ? AND available_date >= ? AND available_date <= ?
             ORDER BY available_date ASC'
        );
        $stmt->execute([$workerId, kb_today(), date('Y-m-d', strtotime("+{$days} days"))]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[KaajBondhu UpcomingAvail] ' . $e->getMessage());
        return [];
    }
}

/** All service rows for a worker (primary first, then sort order). Dual-read helper. */
function kb_worker_services(int $workerId): array {
    try {
        $stmt = kb_pdo()->prepare(
            'SELECT s.id, s.worker_id, s.category_id, s.other_label, s.is_primary, s.sort_order,
                    c.category_name, c.slug
             FROM worker_services s
             LEFT JOIN categories c ON c.id = s.category_id
             WHERE s.worker_id = ?
             ORDER BY s.is_primary DESC, s.sort_order ASC, s.id ASC'
        );
        $stmt->execute([$workerId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[KaajBondhu WorkerServices] ' . $e->getMessage());
        return [];
    }
}

/** Service-area rows for a worker (raw; public output must go through kb_service_area_labels). */
function kb_worker_service_areas(int $workerId): array {
    try {
        $stmt = kb_pdo()->prepare(
            'SELECT id, area_type, value, radius_km FROM worker_service_areas WHERE worker_id = ?
             ORDER BY CASE area_type WHEN \'village\' THEN 0 WHEN \'town\' THEN 1 WHEN \'block\' THEN 2 WHEN \'district\' THEN 3 ELSE 4 END, id ASC'
        );
        $stmt->execute([$workerId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[KaajBondhu WorkerAreas] ' . $e->getMessage());
        return [];
    }
}

/**
 * Aggregated PUBLIC labels for service areas — names/types only.
 * Never includes coordinates, street addresses or any lat/long data.
 */
function kb_service_area_labels(array $areas): array {
    $labels = [];
    foreach ($areas as $a) {
        $type = (string)($a['area_type'] ?? '');
        $value = trim((string)($a['value'] ?? ''));
        if ($value === '') continue;
        $radius = isset($a['radius_km']) && $a['radius_km'] !== null ? (int)$a['radius_km'] : 0;
        switch ($type) {
            case 'village':
            case 'town':
                $labels[] = $value . ($radius > 0 ? ' + ' . $radius . ' km' : '');
                break;
            case 'block':
                $labels[] = $value . ' block' . ($radius > 0 ? ' + ' . $radius . ' km' : '');
                break;
            case 'district':
                $labels[] = $value . ' district' . ($radius > 0 ? ' + ' . $radius . ' km' : '');
                break;
            case 'pin':
                $labels[] = 'PIN ' . $value . ($radius > 0 ? ' + ' . $radius . ' km' : '');
                break;
        }
    }
    return array_values(array_unique($labels));
}

/**
 * Keep exactly one primary worker_services row matching the worker's legacy
 * primary category (workers.category_id stays the searchable primary until Phase 4).
 * Idempotent; never touches workers.is_demo or any other column.
 */
function kb_sync_worker_primary_service(int $workerId, ?int $categoryId, ?string $otherLabel): void {
    try {
        $pdo = kb_pdo();
        if ($categoryId === null || $categoryId <= 0) return;
        $stmt = $pdo->prepare('SELECT id FROM worker_services WHERE worker_id = ? AND is_primary = 1 LIMIT 1');
        $stmt->execute([$workerId]);
        $row = $stmt->fetch();
        if ($row) {
            // Move the primary flag if the category changed; keep UNIQUE(worker, category) intact.
            $dupe = $pdo->prepare('SELECT id FROM worker_services WHERE worker_id = ? AND category_id = ? AND is_primary = 0 LIMIT 1');
            $dupe->execute([$workerId, $categoryId]);
            $dupeRow = $dupe->fetch();
            if ($dupeRow) {
                // The new primary already exists as an additional row: drop the old primary, promote this one.
                $pdo->prepare('DELETE FROM worker_services WHERE id = ?')->execute([(int)$row['id']]);
                $pdo->prepare('UPDATE worker_services SET is_primary = 1, sort_order = 0, other_label = ? WHERE id = ?')
                    ->execute([$otherLabel, (int)$dupeRow['id']]);
            } else {
                $pdo->prepare('UPDATE worker_services SET category_id = ?, other_label = ?, sort_order = 0 WHERE id = ?')
                    ->execute([$categoryId, $otherLabel, (int)$row['id']]);
            }
        } else {
            $pdo->prepare('INSERT INTO worker_services (worker_id, category_id, other_label, is_primary, sort_order) VALUES (?, ?, ?, 1, 0)')
                ->execute([$workerId, $categoryId, $otherLabel]);
        }
    } catch (Throwable $e) {
        error_log('[KaajBondhu SyncPrimaryService] ' . $e->getMessage());
    }
}

/** Days since the newest availability row was updated; null when there are no rows. */
function kb_avail_stale_days(?string $latestUpdate): ?int {
    if (!$latestUpdate) return null;
    $ts = strtotime($latestUpdate);
    if (!$ts) return null;
    return max(0, (int)floor((time() - $ts) / 86400));
}

function kb_today(): string { return date('Y-m-d'); }

function kb_format_date(?string $date): string {
    if (!$date) return '—';
    $ts = strtotime($date);
    return $ts ? kb_localize_date_string(date('d M Y', $ts)) : $date;
}

function kb_format_datetime(?string $dt): string {
    if (!$dt) return '—';
    $ts = strtotime($dt);
    return $ts ? kb_localize_date_string(date('d M Y, h:i A', $ts)) : $dt;
}

function kb_format_wage($amount): string {
    if ($amount === null || $amount === '') return __('common.not_specified');
    return KB_CURRENCY_SYMBOL . number_format((float)$amount, 0, '.', ',') . __('common.per_day');
}

function kb_worker_photo_url(?string $photo): string {
    if (!$photo) return kb_url('assets/images/default-worker.svg');
    if (str_starts_with($photo, 'http')) return $photo;
    return kb_url('uploads/worker-photos/' . ltrim($photo, '/'));
}

function kb_is_demo_worker(array $worker): bool {
    return !empty($worker['is_demo']);
}

function kb_location_label(array $w): string {
    $parts = array_filter([
        $w['village'] ?? '',
        $w['town'] ?? '',
        $w['block'] ?? '',
        $w['district'] ?? '',
        $w['state'] ?? '',
    ]);
    $unique = [];
    foreach ($parts as $p) {
        if (!in_array($p, $unique, true)) $unique[] = $p;
    }
    return implode(', ', $unique);
}

/**
 * Worker search / matching engine (rule-based, database is the only source of truth).
 * Respects demo_mode: live mode (demo_mode=0) never returns fictional demo records.
 */
function kb_search_workers(array $filters, int $page = 1, int $perPage = KB_ITEMS_PER_PAGE): array {
    $where = ["u.status = 'active'", "w.verification_status != 'rejected'", 'w.is_suspended = 0'];
    if (!kb_demo_mode_enabled()) {
        $where[] = 'w.is_demo = 0';
    }

    $whereParams = [];

    $category = trim((string)($filters['category'] ?? ''));
    if ($category !== '') {
        $cat = kb_category_by_slug($category);
        if ($cat) {
            $where[] = 'w.category_id = ?';
            $whereParams[] = (int)$cat['id'];
        } else {
            $where[] = '1=0';
        }
    }

    // Generic location search (matches village, town, block, post_office, district, state, or exact PIN)
    $loc = trim((string)($filters['location'] ?? ''));
    if ($loc !== '') {
        if (preg_match('/^[1-9][0-9]{5}$/', $loc)) {
            $where[] = 'w.pin_code = ?';
            $whereParams[] = $loc;
        } else {
            $where[] = '(w.village LIKE ? OR w.town LIKE ? OR w.block LIKE ? OR w.post_office LIKE ? OR w.district LIKE ? OR w.state LIKE ? OR w.pin_code = ?)';
            $like = '%' . $loc . '%';
            array_push($whereParams, $like, $like, $like, $like, $like, $like, $loc);
        }
    }

    foreach (['village' => 'w.village', 'town' => 'w.town', 'block' => 'w.block', 'district' => 'w.district', 'state' => 'w.state'] as $key => $col) {
        $val = trim((string)($filters[$key] ?? ''));
        if ($val !== '') {
            $where[] = "$col LIKE ?";
            $whereParams[] = '%' . $val . '%';
        }
    }

    $pin = trim((string)($filters['pin_code'] ?? ''));
    if ($pin !== '') {
        $where[] = 'w.pin_code = ?';
        $whereParams[] = $pin;
    }

    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(u.name LIKE ? OR c.category_name LIKE ? OR w.other_category LIKE ? OR w.skills LIKE ? OR w.description LIKE ? OR w.village LIKE ? OR w.town LIKE ?)';
        $ql = "%$q%";
        array_push($whereParams, $ql, $ql, $ql, $ql, $ql, $ql, $ql);
    }

    $minWage = $filters['min_wage'] ?? '';
    $maxWage = $filters['max_wage'] ?? '';
    // Numeric literals (not bound params): COALESCE(...) is an expression without column
    // affinity, so a string-bound param compares TEXT-vs-number on the SQLite seam and
    // silently returns 0 rows. is_numeric() + cast keep this injection-safe.
    if ($minWage !== '' && is_numeric($minWage)) {
        $where[] = 'COALESCE(a.daily_wage, w.daily_wage) >= ' . (float)$minWage;
    }
    if ($maxWage !== '' && is_numeric($maxWage)) {
        $where[] = 'COALESCE(a.daily_wage, w.daily_wage) <= ' . (float)$maxWage;
    }
    $minExp = $filters['min_experience'] ?? '';
    if ($minExp !== '' && is_numeric($minExp)) {
        $where[] = 'w.experience >= ' . (int)$minExp;
    }

    $date = trim((string)($filters['date'] ?? ''));
    if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = '';
    }
    $targetDate = $date !== '' ? $date : kb_today();
    $time = trim((string)($filters['time'] ?? ''));
    $onlyAvailable = !empty($filters['available_only']) || $date !== '' || $time !== '';

    $joinParams = [$targetDate];
    if ($onlyAvailable) {
        $joinAvail = "INNER JOIN availability a ON a.worker_id = w.id AND a.available_date = ? AND a.status IN ('available','partial')";
        if ($time !== '' && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            $timeSec = $time . ':00';
            $where[] = '(a.start_time IS NULL OR a.start_time <= ?)';
            $whereParams[] = $timeSec;
            $where[] = '(a.end_time IS NULL OR a.end_time >= ?)';
            $whereParams[] = $timeSec;
        }
    } else {
        $joinAvail = 'LEFT JOIN availability a ON a.worker_id = w.id AND a.available_date = ?';
    }

    // ---- Phase 4.1: sort allowlist (unknown values fall back to relevance; no injection surface) ----
    $sort = (string)($filters['sort'] ?? 'relevance');
    if (!in_array($sort, ['relevance', 'wage_asc', 'wage_desc', 'experience_desc', 'availability_soon'], true)) {
        $sort = 'relevance';
    }

    // ---- Phase 4.2: consent-first proximity (ephemeral; caller passes coords only from a POST body, never a URL) ----
    $pdo = kb_pdo();
    $geoStatus = 'off';
    $geoRadius = null;
    $geoLat = null;
    $geoLng = null;
    $latRaw = $filters['lat'] ?? null;
    $lngRaw = $filters['lng'] ?? null;
    $radiusRaw = $filters['radius_km'] ?? null;
    if (is_numeric($latRaw) && is_numeric($lngRaw) && is_numeric($radiusRaw)
        && in_array((int)$radiusRaw, [5, 10, 25], true)) {
        $geoLat = (float)$latRaw;
        $geoLng = (float)$lngRaw;
        if ($geoLat >= -90 && $geoLat <= 90 && $geoLng >= -180 && $geoLng <= 180) {
            $geoRadius = (int)$radiusRaw;
            $coordCount = (int)$pdo->query('SELECT COUNT(*) FROM workers WHERE latitude IS NOT NULL AND longitude IS NOT NULL')->fetchColumn();
            if ($coordCount === 0) {
                $geoStatus = 'unavailable'; // no worker shares location data -> manual results, honest note
            } else {
                // Bounding box pre-filter (plain arithmetic, portable), then exact haversine in PHP.
                $latSpan = $geoRadius / 111.0;
                $lngSpan = $geoRadius / (111.0 * max(0.05, cos(deg2rad($geoLat))));
                $cand = $pdo->prepare(
                    'SELECT id, latitude, longitude FROM workers
                     WHERE latitude IS NOT NULL AND longitude IS NOT NULL
                       AND latitude BETWEEN ? AND ? AND longitude BETWEEN ? AND ?'
                );
                $cand->execute([
                    $geoLat - $latSpan, $geoLat + $latSpan,
                    $geoLng - $lngSpan, $geoLng + $lngSpan,
                ]);
                $withinIds = [];
                foreach ($cand->fetchAll() as $c) {
                    if (kb_haversine_km($geoLat, $geoLng, (float)$c['latitude'], (float)$c['longitude']) <= $geoRadius) {
                        $withinIds[] = (int)$c['id'];
                    }
                }
                if ($withinIds === []) {
                    $geoStatus = 'empty';
                    $where[] = '1=0';
                } else {
                    $geoStatus = 'applied';
                    $ph = implode(',', array_fill(0, count($withinIds), '?'));
                    $where[] = "w.id IN ($ph)";
                    array_push($whereParams, ...$withinIds);
                }
            }
        }
    }

    $allParams = array_merge($joinParams, $whereParams);
    $whereSql = implode(' AND ', $where);

    $countStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM workers w
         JOIN users u ON u.id = w.user_id
         LEFT JOIN categories c ON c.id = w.category_id
         $joinAvail
         WHERE $whereSql"
    );
    $countStmt->execute($allParams);
    $total = (int)$countStmt->fetchColumn();

    $page = max(1, $page);
    $perPage = max(1, min(50, $perPage));
    $offset = ($page - 1) * $perPage;

    // ---- Phase 4.1/4.3: stable, explainable ordering. Every sort ends with the same
    // explicit tie-breakers (verification, demo flag, recency id) so pages never shuffle. ----
    $tieBreak = "CASE WHEN w.verification_status = 'verified' THEN 0 ELSE 1 END,
              w.is_demo ASC,
              w.id DESC";
    $soonestSelect = '';
    $preParams = [];
    switch ($sort) {
        case 'wage_asc':
            $order = "COALESCE(a.daily_wage, w.daily_wage) ASC, $tieBreak";
            break;
        case 'wage_desc':
            $order = "COALESCE(a.daily_wage, w.daily_wage) DESC, $tieBreak";
            break;
        case 'experience_desc':
            $order = "w.experience DESC, $tieBreak";
            break;
        case 'availability_soon':
            $soonestSelect = ", (SELECT MIN(a2.available_date) FROM availability a2
                 WHERE a2.worker_id = w.id AND a2.available_date >= ?
                   AND a2.status IN ('available','partial')) AS soonest_date";
            $preParams = [kb_today()];
            $order = "soonest_date IS NULL, soonest_date ASC, $tieBreak";
            break;
        default: // relevance — documented legacy order + id tie-breaker for cross-page stability
            $order = "CASE WHEN a.status = 'available' THEN 0 WHEN a.status = 'partial' THEN 1 ELSE 2 END,
              $tieBreak,
              w.updated_at DESC";
    }
    $sortLabels = [
        'relevance' => 'best match',
        'wage_asc' => 'lowest wage first',
        'wage_desc' => 'highest wage first',
        'experience_desc' => 'most experienced first',
        'availability_soon' => 'soonest availability first',
    ];

    $stmt = $pdo->prepare(
        "SELECT w.*, u.name AS user_name, c.category_name, c.slug AS category_slug,
                a.status AS avail_status, a.available_date AS avail_date, a.start_time, a.end_time,
                a.daily_wage AS avail_wage, a.updated_at AS avail_updated_at$soonestSelect
         FROM workers w
         JOIN users u ON u.id = w.user_id
         LEFT JOIN categories c ON c.id = w.category_id
         $joinAvail
         WHERE $whereSql
         ORDER BY $order
         LIMIT $perPage OFFSET $offset"
    );
    $stmt->execute(array_merge($preParams, $allParams));
    $rows = $stmt->fetchAll();

    // ---- Phase 4.3: fixed-enum reason chips, computed only from predicates actually active. ----
    $minWageN = ($minWage !== '' && is_numeric($minWage)) ? (float)$minWage : null;
    $maxWageN = ($maxWage !== '' && is_numeric($maxWage)) ? (float)$maxWage : null;
    $locIsPin = $loc !== '' && preg_match('/^[1-9][0-9]{5}$/', $loc);
    foreach ($rows as &$row) {
        $reasons = [];
        if ($category !== '' && (string)($row['category_slug'] ?? '') === $category) {
            $reasons[] = 'Exact category';
        }
        if ($onlyAvailable && in_array((string)($row['avail_status'] ?? ''), ['available', 'partial'], true)) {
            $reasons[] = 'Available on your date';
        }
        $rowPin = (string)($row['pin_code'] ?? '');
        if (($pin !== '' && $rowPin === $pin) || ($locIsPin && $rowPin === $loc)) {
            $reasons[] = 'Near your PIN';
        }
        $effWage = $row['avail_wage'] ?? null;
        if ($effWage === null || $effWage === '') $effWage = $row['daily_wage'] ?? null;
        if (($minWageN !== null || $maxWageN !== null) && $effWage !== null && is_numeric($effWage)) {
            $eff = (float)$effWage;
            if (($minWageN === null || $eff >= $minWageN) && ($maxWageN === null || $eff <= $maxWageN)) {
                $reasons[] = 'Matches wage range';
            }
        }
        if ((string)($row['verification_status'] ?? '') === 'verified') {
            $reasons[] = 'Verified';
        }
        $row['reasons'] = $reasons;
        $row['distance_km'] = null;
        $row['distance_label'] = null;
        if ($geoStatus === 'applied' && $geoLat !== null && $row['latitude'] !== null && $row['longitude'] !== null) {
            $d = kb_haversine_km($geoLat, $geoLng, (float)$row['latitude'], (float)$row['longitude']);
            $row['distance_km'] = (int)round($d);
            $row['distance_label'] = '≈ ' . $row['distance_km'] . ' km away';
        }
    }
    unset($row);

    return [
        'workers' => $rows,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => max(1, (int)ceil($total / $perPage)),
        'target_date' => $targetDate,
        'sort' => $sort,
        'sort_label' => $sortLabels[$sort] ?? 'best match',
        'geo_status' => $geoStatus,
        'geo_radius' => $geoRadius,
    ];
}

/** Great-circle distance in km (server-side only; results are never exported at coordinate precision). */
function kb_haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $r = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2 * $r * asin(min(1.0, sqrt($a)));
}

function kb_record_search_history(?int $userId, array $filters): void {
    if (!$userId) return;
    $parts = [];
    if (!empty($filters['category'])) $parts[] = 'Category: ' . $filters['category'];
    if (!empty($filters['q'])) $parts[] = 'Keyword: ' . $filters['q'];
    if (!empty($filters['location'])) $parts[] = 'Location: ' . $filters['location'];
    if (!empty($filters['village'])) $parts[] = 'Village: ' . $filters['village'];
    if (!empty($filters['district'])) $parts[] = 'District: ' . $filters['district'];
    if (!empty($filters['pin_code'])) $parts[] = 'PIN: ' . $filters['pin_code'];
    if (!empty($filters['date'])) $parts[] = 'Date: ' . $filters['date'];
    if (empty($parts)) return;
    $summary = mb_substr(implode(' · ', $parts), 0, 250);
    // Phase 4.4 hygiene: search_history stores terms + broad locality ONLY — never GPS-ish keys.
    $filters = array_diff_key($filters, array_flip(['lat', 'lng', 'radius_km']));
    $qs = mb_substr(http_build_query(array_filter($filters, fn($v) => $v !== '' && $v !== null)), 0, 490);
    try {
        $stmt = kb_pdo()->prepare('INSERT INTO search_history (user_id, query_summary, query_string) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $summary, $qs]);
    } catch (Throwable $e) {
        error_log('[KaajBondhu SearchHistory] ' . $e->getMessage());
    }
}

function kb_is_worker_saved(int $userId, int $workerId): bool {
    try {
        $stmt = kb_pdo()->prepare('SELECT 1 FROM saved_workers WHERE user_id = ? AND worker_id = ? LIMIT 1');
        $stmt->execute([$userId, $workerId]);
        return (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function kb_profile_completion(array $user, array $worker): int {
    $checks = [
        !empty($user['name']),
        !empty($user['mobile']),
        !empty($worker['category_id']),
        !empty($worker['village']) || !empty($worker['town']),
        !empty($worker['pin_code']),
        !empty($worker['district']),
        !empty($worker['daily_wage']),
        !empty($worker['skills']),
        !empty($worker['description']),
        !empty($worker['profile_photo']),
    ];
    $done = count(array_filter($checks));
    return (int)round(($done / count($checks)) * 100);
}

function kb_pagination_html(array $result, string $baseQuery): string {
    if ($result['total_pages'] <= 1) return '';
    $html = '<nav class="pagination" aria-label="Pagination">';
    for ($i = 1; $i <= $result['total_pages']; $i++) {
        $sep = strpos($baseQuery, '?') === false ? '?' : '&';
        $url = $baseQuery . $sep . 'page=' . $i;
        $active = $i === $result['page'] ? ' active' : '';
        $html .= '<a class="page-link' . $active . '" href="' . kb_e($url) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

function kb_flash(string $type, string $message): void {
    kb_start_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function kb_take_flash(): ?array {
    kb_start_session();
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function kb_redirect(string $path): void {
    header('Location: ' . kb_url($path));
    exit;
}

function kb_setting(string $key, string $default = ''): string {
    static $settingsCache = null;
    if ($settingsCache === null) {
        $settingsCache = [];
        try {
            $rows = kb_pdo()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
            foreach ($rows as $r) {
                $settingsCache[$r['setting_key']] = (string)($r['setting_value'] ?? '');
            }
        } catch (Throwable $e) {
            return $default;
        }
    }
    return array_key_exists($key, $settingsCache) ? $settingsCache[$key] : $default;
}

function kb_set_setting(string $key, string $value): void {
    $stmt = kb_pdo()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

/**
 * Lightweight inline SVG icon library (zero external icon packages/fonts/CDNs).
 * All icons inherit currentColor and stay crisp on every OS/browser (no emoji tofu boxes).
 */
function kb_icon(string $name, string $cls = 'ico'): string {
    static $paths = [
        'droplet'      => '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>',
        'bolt'         => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'hammer'       => '<path d="M15 12l-8.5 8.5a2.12 2.12 0 1 1-3-3L12 9"/><path d="M17.64 15L22 10.64"/><path d="M20.91 11.7l-1.25-1.25c-.6-.6-.93-1.4-.93-2.25V7.86c0-.55-.45-1-1-1H16.4c-.84 0-1.65-.33-2.25-.93L12.9 4.68c-.6-.6-1.4-.93-2.25-.93H10"/><path d="M11 4l5 5"/>',
        'brush'        => '<path d="M9.06 11.9l8.07-8.06a2.85 2.85 0 1 1 4.03 4.03l-8.06 8.08"/><path d="M7.07 14.94c-1.66 0-3 1.35-3 3.02 0 1.33-2.5 1.52-2 2.02 1.08 1.1 2.49 2.02 4 2.02 2.2 0 4-1.8 4-4.04a3.01 3.01 0 0 0-3-3.02z"/>',
        'layers'       => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'sparkles'     => '<path d="M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3z"/><path d="M19 3v4M21 5h-4"/>',
        'sprout'       => '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>',
        'hardhat'      => '<path d="M2 18a1 1 0 0 0 1 1h18a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v2z"/><path d="M10 10V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v5"/><path d="M4 15v-3a8 8 0 0 1 16 0v3"/>',
        'wrench'       => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'grid'         => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'search'       => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'home'         => '<path d="M3 10.5L12 3l9 7.5"/><path d="M5 10v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V10"/>',
        'info'         => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'shield'       => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'lock'         => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'users'        => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'         => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'briefcase'    => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'calendar'     => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'clock'        => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'pin'          => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'bookmark'     => '<path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>',
        'mail'         => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'phone'        => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'message'      => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'file'         => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'settings'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09c-.66 0-1.25.4-1.51 1z"/>',
        'log'          => '<polyline points="4 17 10 11 4 5"/><line x1="12" y1="19" x2="20" y2="19"/>',
        'logout'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'check'        => '<polyline points="20 6 9 17 4 12"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/>',
        'alert'        => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'flag'         => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>',
        'camera'       => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'send'         => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'eye'          => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'compass'      => '<circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
        'tag'          => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        'arrow-right'  => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'arrow-left'   => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'external'     => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
        'menu'         => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'x'            => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'star'         => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'trash'        => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'edit'         => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'plus'         => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'trending'     => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
        'history'      => '<path d="M3 3v5h5"/><path d="M3.05 13A9 9 0 1 0 6 5.3L3 8"/><polyline points="12 7 12 12 15 15"/>',
        'wallet'       => '<path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4h-4z"/>',
        'filter'       => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'heart'        => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
    ];
    $p = $paths[$name] ?? $paths['grid'];
    return '<svg class="' . kb_e($cls) . '" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function kb_cat_icon_name(string $slug): string {
    return match ($slug) {
        'plumber' => 'droplet',
        'electrician' => 'bolt',
        'carpenter' => 'hammer',
        'painter' => 'brush',
        'mason' => 'layers',
        'cleaner', 'cleaning' => 'sparkles',
        'agricultural-worker', 'agriculture' => 'sprout',
        'construction-helper', 'construction-labour' => 'hardhat',
        'mechanic' => 'wrench',
        default => 'grid',
    };
}

function kb_cat_theme_class(string $slug): string {
    return match ($slug) {
        'plumber' => 'cat-blue',
        'electrician' => 'cat-amber',
        'carpenter' => 'cat-peach',
        'painter' => 'cat-lime',
        'mason' => 'cat-rose',
        'cleaner', 'cleaning' => 'cat-teal',
        'agricultural-worker', 'agriculture' => 'cat-green',
        'construction-helper', 'construction-labour' => 'cat-sand',
        'mechanic' => 'cat-slate',
        default => 'cat-violet',
    };
}

function kb_initials(string $name): string {
    $clean = trim(preg_replace('/\(demo\)/i', '', $name) ?? $name);
    $parts = preg_split('/\s+/', $clean) ?: [];
    $out = '';
    foreach ($parts as $p) {
        if ($p !== '') {
            $out .= mb_strtoupper(mb_substr($p, 0, 1));
            if (mb_strlen($out) >= 2) break;
        }
    }
    return $out !== '' ? $out : 'KB';
}
