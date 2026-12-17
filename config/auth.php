<?php
/**
 * KaajBondhu - Authentication & Session Handling
 */
declare(strict_types=1);

require_once __DIR__ . '/app.php';

function kb_start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('KAAJBONDHU_SESSID');
    session_start();

    // Phase 6: idle timeout — admins get a shorter window than members.
    if (!empty($_SESSION['user_id'])) {
        $idleLimit = ((string)($_SESSION['role'] ?? '')) === 'admin' ? (int)KB_ADMIN_IDLE_TIMEOUT : (int)KB_SESSION_IDLE_TIMEOUT;
        $last = (int)($_SESSION['last_activity'] ?? $_SESSION['login_time'] ?? time());
        if (time() - $last > $idleLimit) {
            $_SESSION = [];
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            session_destroy();
            return; // session gone; require_login/require_role will redirect honestly
        }
    }
    if (!empty($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    }
}

function kb_regenerate_session(): void {
    kb_start_session();
    if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
}

function kb_current_user(): ?array {
    kb_start_session();
    if (empty($_SESSION['user_id'])) return null;
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        require_once __DIR__ . '/database.php';
        $stmt = kb_pdo()->prepare('SELECT id, name, mobile, email, role, status, created_at FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$_SESSION['user_id']]);
        $row = $stmt->fetch();
        $cache = $row ?: null;
    } catch (Throwable $e) {
        error_log('[KaajBondhu Auth] ' . $e->getMessage());
        $cache = null;
    }
    return $cache;
}

function kb_is_logged_in(): bool { return kb_current_user() !== null; }

function kb_user_role(): ?string {
    $u = kb_current_user();
    return $u['role'] ?? null;
}

/**
 * Validate a post-login redirect target (Phase 2): same-origin path only —
 * must start with '/', no scheme/protocol-relative '//', no '..' or '\',
 * and match "/something.php" with an optional simple query string.
 */
function kb_safe_next(?string $next): ?string {
    if ($next === null) return null;
    $next = trim($next);
    if ($next === '' || strlen($next) > 300) return null;
    if ($next[0] !== '/') return null;
    if (strpos($next, '//') !== false || strpos($next, '\\') !== false) return null;
    if (strpos($next, '..') !== false) return null;
    if (preg_match('#^/[A-Za-z0-9_\-/]+\.php(\?[A-Za-z0-9_\-=.%]*)?$#', $next) !== 1) return null;
    return $next;
}

/** Current relative path (+ query) on this host, for redirect-after-login. */
function kb_current_path(): string {
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
    $path = (string)(parse_url($uri, PHP_URL_PATH) ?: '/');
    $query = (string)parse_url($uri, PHP_URL_QUERY);
    $out = '/' . ltrim($path, '/');
    return $query !== '' ? $out . '?' . $query : $out;
}

/** Role-area prefix guard: an admin next must not bounce a resident into /admin/ (defense in depth). */
function kb_next_allowed_for_role(?string $next, ?string $role): bool {
    if ($next === null) return false;
    if (strpos($next, '/admin/') === 0) return $role === 'admin';
    if (strpos($next, '/user/') === 0) return $role === 'user';
    if (strpos($next, '/worker/') === 0) return $role === 'worker';
    return true; // public pages (index, find-worker, ...)
}

function kb_require_login(string $redirect = 'login.php'): void {
    if (!kb_is_logged_in()) {
        $target = $redirect;
        if ($target === 'login.php') {
            $next = kb_safe_next(kb_current_path());
            $target = $next !== null ? 'login.php?next=' . rawurlencode($next) : $redirect;
        }
        header('Location: ' . kb_url($target));
        exit;
    }
}

function kb_require_role(array $roles, string $redirect = 'login.php'): void {
    $u = kb_current_user();
    if (!$u) {
        $target = $redirect;
        if ($target === 'login.php') {
            $next = kb_safe_next(kb_current_path());
            $target = $next !== null ? 'login.php?next=' . rawurlencode($next) : $redirect;
        }
        header('Location: ' . kb_url($target));
        exit;
    }
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        $dashUrl = htmlspecialchars(kb_url(kb_dashboard_url_for_role($u['role'])), ENT_QUOTES, 'UTF-8');
        $homeUrl = htmlspecialchars(kb_url('index.php'), ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Unauthorized Access | KaajBondhu</title>'
           . '<style>body{margin:0;font-family:system-ui,-apple-system,sans-serif;background:#F8F7F2;color:#202B27;display:grid;place-items:center;min-height:100vh;padding:20px}'
           . '.box{background:#fff;border:1px solid #E5E8E3;border-radius:18px;padding:36px 28px;max-width:480px;text-align:center;box-shadow:0 12px 32px rgba(7,61,44,.08)}'
           . '.kicker{display:inline-block;padding:4px 12px;border-radius:999px;background:#FDF5E3;color:#8A5208;font-size:.78rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;margin-bottom:10px}'
           . 'h1{margin:4px 0 10px;font-size:1.55rem;color:#073D2C}p{margin:0 0 22px;color:#505C56;line-height:1.55}'
           . '.actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}'
           . 'a.btn{display:inline-flex;align-items:center;min-height:44px;padding:0 20px;border-radius:12px;background:#145C43;color:#fff;text-decoration:none;font-weight:700;font-size:.94rem}'
           . 'a.btn-alt{background:#fff;color:#145C43;border:1.5px solid #145C43}</style></head>'
           . '<body><div class="box"><span class="kicker">Error 403</span><h1>Unauthorized Access</h1><p>Your account does not have permission to access this section.</p>'
           . '<div class="actions"><a class="btn" href="' . $dashUrl . '">Go to Your Dashboard</a><a class="btn btn-alt" href="' . $homeUrl . '">Back Home</a></div></div></body></html>';
        exit;
    }
}

function kb_login_user(array $user): void {
    kb_regenerate_session();
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['login_time'] = time();
}

function kb_logout_user(): void {
    kb_start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function kb_dashboard_url_for_role(?string $role): string {
    return match ($role) {
        'admin' => 'admin/dashboard.php',
        'worker' => 'worker/dashboard.php',
        default => 'user/dashboard.php',
    };
}

/** Login throttling helpers (stored in session + DB login_attempts via settings-free approach). */
function kb_login_attempts_key(string $mobile): string {
    return 'login_attempts_' . preg_replace('/\D+/', '', $mobile);
}
function kb_login_attempts_count(string $mobile): int {
    kb_start_session();
    $k = kb_login_attempts_key($mobile);
    $rec = $_SESSION[$k] ?? null;
    if (!is_array($rec)) return 0;
    if (time() - (int)$rec['first'] > KB_LOGIN_LOCKOUT_MINUTES * 60) return 0;
    return (int)$rec['count'];
}
function kb_login_record_failure(string $mobile): void {
    kb_start_session();
    $k = kb_login_attempts_key($mobile);
    $rec = $_SESSION[$k] ?? null;
    if (!is_array($rec) || time() - (int)$rec['first'] > KB_LOGIN_LOCKOUT_MINUTES * 60) {
        $_SESSION[$k] = ['count' => 1, 'first' => time()];
    } else {
        $_SESSION[$k]['count']++;
    }
}
function kb_login_clear_failures(string $mobile): void {
    kb_start_session();
    unset($_SESSION[kb_login_attempts_key($mobile)]);
}
