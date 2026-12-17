<?php
/**
 * KaajBondhu - One-command local setup (CLI only).
 *
 *   php setup.php            initialise the demo database (idempotent)
 *   php setup.php --fresh    drop and rebuild it
 *
 * What it does:
 *   1. creates .env from .env.example if missing
 *   2. loads .env (config/env.php)
 *   3. builds the database — SQLite (default, zero install) or MySQL —
 *      importing database/schema.sql + database/demo-data.sql (demo data)
 *   4. provisions the demo administrator account
 *
 * After it finishes:  php -S localhost:8000 router.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: run from the command line — php setup.php\n");
}

chdir(__DIR__); // all relative paths resolve from the repository root
$fresh = in_array('--fresh', $argv ?? [], true);

// ── 1. .env bootstrap ─────────────────────────────────────────
$envFile = __DIR__ . '/.env';
if (!is_file($envFile)) {
    if (!copy(__DIR__ . '/.env.example', $envFile)) {
        fwrite(STDERR, "Error: could not create .env from .env.example\n");
        exit(1);
    }
    echo "[1/4] Created .env from .env.example\n";
} else {
    echo "[1/4] .env found\n";
}

// ── 2. load environment + app functions ───────────────────────
require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/includes/functions.php'; // kb_pdo(), validators (loads config/database.php)

$driver = getenv('KB_DB_DRIVER') ?: 'sqlite';

// ── 3. database ───────────────────────────────────────────────
/** Port of tools/preview/convert.py: MySQL dialect → SQLite dialect. */
function kb_mysql_to_sqlite(string $sql): string
{
    $sql = (string)preg_replace('/CREATE DATABASE IF NOT EXISTS.*?;/s', '', $sql);
    $sql = (string)preg_replace('/^\s*USE\s+\S+\s*;/mi', '', $sql);
    $sql = (string)preg_replace('/SET FOREIGN_KEY_CHECKS\s*=\s*\d+\s*;/i', '', $sql);
    $sql = (string)preg_replace('/id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT/', 'id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT', $sql);
    $sql = (string)preg_replace('/^\s*PRIMARY KEY \(id\),?\s*$/mi', '', $sql);
    $sql = (string)preg_replace('/UNIQUE KEY \w+ \(([^)]*)\)/', 'UNIQUE ($1)', $sql);
    $sql = (string)preg_replace('/^\s*(UNIQUE\s+)?KEY \w+ \([^)]*\),?\s*$/mi', '', $sql);
    $sql = (string)preg_replace('/ENUM\([^)]*\)/', 'TEXT', $sql);
    $sql = (string)preg_replace('/\s*ON UPDATE CURRENT_TIMESTAMP/', '', $sql);
    $sql = (string)preg_replace('/\) ENGINE=InnoDB[^;]*;/', ');', $sql);
    $sql = (string)preg_replace_callback('/ON DUPLICATE KEY UPDATE\s*(.*?)(?=;)/is', static function (array $m): string {
        $body = (string)preg_replace('/(\w+)\s*=\s*VALUES\((\w+)\)/', '$1 = excluded.$2', $m[1]);
        return 'ON CONFLICT DO UPDATE SET ' . $body;
    }, $sql);
    $sql = (string)preg_replace('/,(\s*)\)/', '$1)', $sql);
    $sql = (string)preg_replace('/\(\s*,/', '(', $sql);
    $today = date('Y-m-d');
    $sql = (string)preg_replace_callback('/DATE_ADD\(\s*CURDATE\(\)\s*,\s*INTERVAL\s+(\d+)\s+DAY\s*\)/i', static function (array $m) use ($today): string {
        return "'" . date('Y-m-d', strtotime('+' . (int)$m[1] . ' days', strtotime($today))) . "'";
    }, $sql);
    $sql = (string)preg_replace('/CURDATE\(\)/i', "'" . $today . "'", $sql);
    return $sql;
}

/** Import schema + demo seed into the configured database. */
function kb_import_schema_and_demo(bool $sqlite): void
{
    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    $demo = file_get_contents(__DIR__ . '/database/demo-data.sql');
    if ($schema === false || $demo === false) {
        fwrite(STDERR, "Error: database/schema.sql or database/demo-data.sql missing\n");
        exit(1);
    }
    if ($sqlite) {
        $schema = kb_mysql_to_sqlite($schema);
        $demo = kb_mysql_to_sqlite($demo);
    } else {
        // MySQL: drop statements the server should not re-run on import
        $schema = (string)preg_replace('/CREATE DATABASE IF NOT EXISTS.*?;/s', '', $schema);
        $schema = (string)preg_replace('/^\s*USE\s+\S+\s*;/mi', '', $schema);
        $schema = (string)preg_replace('/SET FOREIGN_KEY_CHECKS\s*=\s*\d+\s*;/i', '', $schema);
        $demo = (string)preg_replace('/SET FOREIGN_KEY_CHECKS\s*=\s*\d+\s*;/i', '', $demo);
    }
    $pdo = kb_pdo();
    $pdo->exec($schema);
    $pdo->exec($demo);
    if ($sqlite) {
        $violations = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
        if ($violations) {
            fwrite(STDERR, 'Error: import finished with ' . count($violations) . " foreign-key violation(s).\n");
            foreach ($violations as $v) {
                fwrite(STDERR, '  ' . json_encode($v) . "\n");
            }
            exit(1);
        }
    }
}

if ($driver === 'sqlite') {
    $raw = getenv('KB_DB_SQLITE_PATH') ?: 'var/kaajbondhu.sqlite';
    // Absolutise so the web server resolves the file regardless of CWD.
    $isAbsolute = $raw[0] === '/' || (bool)preg_match('#^[A-Za-z]:[\\\\/]#', $raw);
    $dbPath = $isAbsolute ? $raw : __DIR__ . '/' . ltrim(str_replace('\\', '/', $raw), './');
    $dbPath = str_replace('\\', '/', $dbPath);
    // Persist the absolute path back into .env (idempotent).
    $envBody = (string)file_get_contents($envFile);
    $envBody = (string)preg_replace('/^KB_DB_SQLITE_PATH=.*$/m', 'KB_DB_SQLITE_PATH=' . $dbPath, $envBody, 1);
    file_put_contents($envFile, $envBody);
    putenv('KB_DB_SQLITE_PATH=' . $dbPath);
    $_ENV['KB_DB_SQLITE_PATH'] = $dbPath;

    $hasTables = false;
    if (is_file($dbPath) && filesize($dbPath) > 0) {
        try {
            $probe = new PDO('sqlite:' . $dbPath);
            $hasTables = (bool)$probe->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'users'")->fetchColumn();
        } catch (Throwable $e) {
            $hasTables = false;
        }
    }
    if ($hasTables && !$fresh) {
        echo "[2/4] SQLite database already initialised: {$dbPath}\n";
        echo "      (use php setup.php --fresh to rebuild it)\n";
    } else {
        if (is_file($dbPath)) {
            unlink($dbPath);
        }
        $dir = dirname($dbPath);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            fwrite(STDERR, "Error: could not create directory {$dir}\n");
            exit(1);
        }
        echo "[2/4] Building SQLite database: {$dbPath}\n";
        kb_import_schema_and_demo(true);
    }
} else {
    echo "[2/4] Importing into MySQL via KB_DB_HOST=" . (getenv('KB_DB_HOST') ?: 'localhost') . "\n";
    try {
        kb_import_schema_and_demo(false);
    } catch (Throwable $e) {
        fwrite(STDERR, "MySQL import failed: " . $e->getMessage() . "\n");
        fwrite(STDERR, "Check KB_DB_* values in .env and that the database/user exist.\n");
        exit(1);
    }
}

// ── 4. demo administrator ─────────────────────────────────────
$adminMobile = '9000000099';
$adminPass = 'Admin@1234';
$exists = kb_pdo()->prepare('SELECT id FROM users WHERE mobile = ?');
$exists->execute([$adminMobile]);
if (!$exists->fetch()) {
    kb_pdo()->prepare(
        'INSERT INTO users (name, mobile, email, password_hash, role, status)
         VALUES (?, ?, ?, ?, \'admin\', \'active\')
         ON DUPLICATE KEY UPDATE role = \'admin\', status = \'active\''
    )->execute(['KaajBondhu Admin', $adminMobile, 'admin@kaajbondhu.local', password_hash($adminPass, PASSWORD_DEFAULT)]);
    echo "[3/4] Demo administrator created\n";
} else {
    echo "[3/4] Demo administrator already present\n";
}
echo "[4/4] Setup complete\n";

echo <<<TXT

Next steps
----------
  php -S localhost:8000 router.php
  open http://localhost:8000

Demo accounts (all demo profiles are clearly labelled fictional)
---------------------------------------------------------------
  Resident   9000000001 / Demo@1234
  Worker     9000000002 / Demo@1234
  Admin      {$adminMobile} / {$adminPass}

Optional AI: put a Google AI Studio key in .env (GEMINI_API_KEY=...)
— without it the assistant runs in honest "not configured" mode.

TXT;
