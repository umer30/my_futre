<?php
declare(strict_types=1);

function app_config(): array {
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/../config.php';
        $cfg = is_file($file) ? require $file : require __DIR__ . '/../config.example.php';
    }
    return $cfg;
}

// Ek hi timezone: PHP (XAMPP default Europe/Berlin) aur MariaDB NOW() (server time)
// mein farq se naya institute/offer 'future' lagta tha. Pakistan time (DST nahi).
date_default_timezone_set((string)(app_config()['timezone'] ?? 'Asia/Karachi'));

function db(): ?PDO {
    static $pdo = null;
    static $tried = false;
    if ($tried) return $pdo;
    $tried = true;
    $c = app_config();
    try {
        $dsn = 'mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // DB session ka NOW() bhi PHP wale offset par (live server UTC ho tab bhi).
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    } catch (Throwable $ex) {
        error_log('DB connect failed: ' . $ex->getMessage());
        $pdo = null;
    }
    return $pdo;
}

function db_setup_notice(): string {
    return '<div class="alert">Database connect nahi ho raha. README parho: phpMyAdmin mein <b>test_series</b> database banao, phir <b>database/schema.sql</b>, <b>database/seed-sample.sql</b> aur <b>database/seed-phase2a.sql</b> aur <b>database/seed-phase2b.sql</b> aur <b>database/update-2026-12-12.sql</b> import karo, aur config.php check karo.</div>';
}
