<?php
/**
 * KaajBondhu - Database Configuration (PDO / MySQL)
 * Reads credentials from server environment variables (KB_DB_HOST, KB_DB_NAME, KB_DB_USER, KB_DB_PASS)
 * or an optional private file outside public_html (../kaajbondhu-secrets.php).
 * On shared hosting without env vars, create ../kaajbondhu-secrets.php above public_html
 * or edit local values here (config/ is blocked from web access via .htaccess).
 */
declare(strict_types=1);

require_once __DIR__ . '/env.php'; // loads the repository-root .env (no-op if absent)

function kb_db_config(): array {
    $externalSecrets = dirname(__DIR__, 2) . '/kaajbondhu-secrets.php';
    $ext = is_file($externalSecrets) ? (require $externalSecrets) : [];
    if (!is_array($ext)) $ext = [];

    return [
        'host' => getenv('KB_DB_HOST') ?: ($ext['db_host'] ?? 'localhost'),
        'name' => getenv('KB_DB_NAME') ?: ($ext['db_name'] ?? 'kaajbondhu_db'),
        'user' => getenv('KB_DB_USER') ?: ($ext['db_user'] ?? 'your_db_username'),
        'pass' => getenv('KB_DB_PASS') ?: ($ext['db_pass'] ?? ''),
        'charset' => 'utf8mb4',
    ];
}

/** Rewrite MySQL-only SQL constructs so the same queries run on SQLite (local dev only). */
function kb_sqlite_rewrite(string $sql): string {
    if (stripos($sql, 'ON DUPLICATE KEY UPDATE') !== false) {
        $sql = (string)preg_replace('/ON\s+DUPLICATE\s+KEY\s+UPDATE\s+/i', 'ON CONFLICT DO UPDATE SET ', $sql);
        $sql = (string)preg_replace('/(\b[A-Za-z_]\w*)\s*=\s*VALUES\s*\((\w+)\)/i', '$1 = excluded.$2', $sql);
    }
    $sql = (string)preg_replace('/DATE_ADD\s*\(\s*([^,]+?)\s*,\s*INTERVAL\s+(\?|\d+)\s+DAY\s*\)/i', 'DATE_ADD($1, $2)', $sql);
    return $sql;
}

/** PDO subclass used only for the opt-in SQLite dev driver (rewrites MySQL-only SQL). */
trait KbSqliteRewriteTrait {
    public function prepare(string $query, array $options = []): PDOStatement|false {
        return parent::prepare(kb_sqlite_rewrite($query), $options);
    }
    public function query(string $query, mixed ...$args): PDOStatement|false {
        return parent::query(kb_sqlite_rewrite($query), ...$args);
    }
    public function exec(string $query): int|false {
        return parent::exec(kb_sqlite_rewrite($query));
    }
}
if (class_exists(\Pdo\Sqlite::class)) {
    class KbSqlitePdo extends \Pdo\Sqlite { use KbSqliteRewriteTrait; }
} else {
    class KbSqlitePdo extends PDO { use KbSqliteRewriteTrait; }
}

function kb_pdo(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $c = kb_db_config();

    // Opt-in local development driver: KB_DB_DRIVER=sqlite (+ KB_DB_SQLITE_PATH).
    // Production/default behaviour is unchanged: MySQL via PDO below.
    $driver = getenv('KB_DB_DRIVER') ?: ($c['driver'] ?? 'mysql');
    if ($driver === 'sqlite') {
        $path = getenv('KB_DB_SQLITE_PATH') ?: ($c['sqlite_path'] ?? '');
        if ($path === '') {
            $path = dirname(__DIR__, 2) . '/kaajbondhu-local.sqlite';
        }
        try {
            $pdo = new KbSqlitePdo('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');
            // MySQL function shims used by the existing queries.
            $register = static function (PDO $conn, string $name, callable $fn, int $argc): void {
                if ($conn instanceof \Pdo\Sqlite) {
                    $conn->createFunction($name, $fn, $argc);
                } else {
                    $conn->sqliteCreateFunction($name, $fn, $argc);
                }
            };
            $register($pdo, 'CURDATE', static fn(): string => date('Y-m-d'), 0);
            $register($pdo, 'NOW', static fn(): string => date('Y-m-d H:i:s'), 0);
            $register($pdo, 'FIELD', static function (mixed $needle, mixed ...$haystack): int {
                foreach ($haystack as $i => $v) {
                    if ((string)$v === (string)$needle) return $i + 1;
                }
                return 0;
            }, -1);
            $register($pdo, 'DATE_ADD', static function (mixed $date, mixed $days): string {
                $base = is_string($date) && $date !== '' ? strtotime($date) : time();
                if ($base === false) $base = time();
                return date('Y-m-d', $base + ((int)$days) * 86400);
            }, 2);
            return $pdo;
        } catch (PDOException $e) {
            error_log('[KaajBondhu DB] sqlite: ' . $e->getMessage());
            if (PHP_SAPI === 'cli') throw $e;
            http_response_code(500);
            exit('Database connection failed. Please verify database configuration or try again later.');
        }
    }

    $dsn = "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}";
    try {
        $pdo = new PDO($dsn, (string)$c['user'], (string)$c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Pin the session clock to the app timezone (config/app.php: Asia/Kolkata)
        // so CURRENT_TIMESTAMP / CURDATE() are IST regardless of server defaults
        // (review Minor #2 — keeps the report day-limit on one consistent clock).
        $pdo->exec("SET time_zone = '+05:30'");
    } catch (PDOException $e) {
        error_log('[KaajBondhu DB] ' . $e->getMessage());
        if (PHP_SAPI === 'cli') throw $e;
        http_response_code(500);
        exit('Database connection failed. Please verify database configuration or try again later.');
    }
    return $pdo;
}
