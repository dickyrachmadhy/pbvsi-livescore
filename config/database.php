<?php
/**
 * Database Configuration for phpMyAdmin (MySQL/MariaDB)
 * Loads environment-specific secrets from gitignored `config/local.php` (if present),
 * falling back to environment variables and then default local WAMP credentials.
 */

$localCfgFile = __DIR__ . DIRECTORY_SEPARATOR . 'local.php';
$localCfg = is_file($localCfgFile) ? (require $localCfgFile) : [];
if (!is_array($localCfg)) {
    $localCfg = [];
}

define('DB_HOST', $localCfg['DB_HOST'] ?? (getenv('DB_HOST') ?: '127.0.0.1'));
define('DB_PORT', $localCfg['DB_PORT'] ?? (getenv('DB_PORT') ?: '3306'));
define('DB_NAME', $localCfg['DB_NAME'] ?? (getenv('DB_NAME') ?: 'volleyball_livescore'));
define('DB_USER', $localCfg['DB_USER'] ?? (getenv('DB_USER') ?: 'root'));
define('DB_PASS', array_key_exists('DB_PASS', $localCfg) ? $localCfg['DB_PASS'] : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : ''));
define('DB_CHARSET', $localCfg['DB_CHARSET'] ?? (getenv('DB_CHARSET') ?: 'utf8mb4'));

define('BASE_DIR', dirname(__DIR__));
define('DATA_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'data');
define('UPLOAD_TOURNAMENT_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tournaments');
define('UPLOAD_TEAM_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'teams');
define('UPLOAD_SPONSOR_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'sponsors');

// Ensure required directories exist
foreach ([DATA_DIR, UPLOAD_TOURNAMENT_DIR, UPLOAD_TEAM_DIR, UPLOAD_SPONSOR_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

function getDB() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensureTvSchema($pdo);
        return $pdo;
    } catch (PDOException $e) {
        // Attempt auto-create DB on unknown database error
        if (strpos($e->getMessage(), 'Unknown database') !== false) {
            try {
                $tmpDsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=' . DB_CHARSET;
                $tmpPdo = new PDO($tmpDsn, DB_USER, DB_PASS, $options);
                $sqlFile = BASE_DIR . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'volleyball_livescore.sql';
                if (file_exists($sqlFile)) {
                    $tmpPdo->exec(file_get_contents($sqlFile));
                    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                    require_once __DIR__ . '/sync.php';
                    syncAllJson();
                    return $pdo;
                }
            } catch (Exception $inner) {
                throw new RuntimeException('Koneksi database gagal saat auto-setup: ' . $inner->getMessage());
            }
        }
        throw new RuntimeException('Koneksi ke MySQL/phpMyAdmin gagal: ' . $e->getMessage());
    }
}

function ensureTvSchema($pdo) {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `tv_sponsors` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(120) NOT NULL DEFAULT '',
            `logo` VARCHAR(255) NOT NULL,
            `sort_order` INT DEFAULT 0,
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `admin_login_logs` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `full_name` VARCHAR(150) NOT NULL,
            `phone` VARCHAR(40) NOT NULL,
            `device_type` VARCHAR(40) DEFAULT 'Unknown',
            `os` VARCHAR(60) DEFAULT 'Unknown',
            `browser` VARCHAR(60) DEFAULT 'Unknown',
            `screen_size` VARCHAR(30) DEFAULT '',
            `user_agent` TEXT DEFAULT NULL,
            `ip_address` VARCHAR(64) DEFAULT '',
            `session_id` VARCHAR(128) DEFAULT '',
            `login_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `logout_at` DATETIME DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $cols = $pdo->query("SHOW COLUMNS FROM `matches`")->fetchAll(PDO::FETCH_COLUMN);
        $addCols = [
            'vc_a' => "ADD COLUMN `vc_a` TINYINT DEFAULT 0 AFTER `timeouts_b`",
            'vc_b' => "ADD COLUMN `vc_b` TINYINT DEFAULT 0 AFTER `vc_a`",
            'sub_a' => "ADD COLUMN `sub_a` TINYINT DEFAULT 0 AFTER `vc_b`",
            'sub_b' => "ADD COLUMN `sub_b` TINYINT DEFAULT 0 AFTER `sub_a`",
            'foul_a' => "ADD COLUMN `foul_a` TINYINT DEFAULT 0 AFTER `sub_b`",
            'foul_b' => "ADD COLUMN `foul_b` TINYINT DEFAULT 0 AFTER `foul_a`",
            'match_started_at' => "ADD COLUMN `match_started_at` DATETIME NULL AFTER `foul_b`",
            'escorer_json' => "ADD COLUMN `escorer_json` LONGTEXT NULL AFTER `match_started_at`",
        ];
        foreach ($addCols as $col => $sql) {
            if (!in_array($col, $cols, true)) {
                $pdo->exec("ALTER TABLE `matches` $sql");
            }
        }
    } catch (Exception $e) {
        // Ignore if permissions/tables not yet ready
    }
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function handleUpload($fileKey, $targetDir, $prefix = 'img') {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $file = $_FILES[$fileKey];
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Format file harus PNG, JPG, WEBP, GIF, atau SVG.');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file maksimal 5 MB.');
    }

    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0775, true);
    }

    $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Gagal mengunggah file logo.');
    }

    $relFolder = str_replace(BASE_DIR . DIRECTORY_SEPARATOR, '', $targetDir);
    return str_replace('\\', '/', $relFolder) . '/' . $filename;
}

function readRequestJson() {
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function cleanStr($val, $default = '') {
    if ($val === null) {
        return $default;
    }
    return trim((string)$val);
}

function getBaseUrlPrefix() {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('#^(.*?)/(panel|api)(/|$)#', $script, $m)) {
        return $m[1];
    }
    $dir = dirname($script);
    return ($dir === '/' || $dir === '\\' || $dir === '.') ? '' : rtrim($dir, '/');
}

function assetUrl($path) {
    if (!$path) {
        return '';
    }
    if (preg_match('#^https?://#i', $path) || strpos($path, 'data:') === 0) {
        return $path;
    }
    $prefix = getBaseUrlPrefix();
    return $prefix . '/' . ltrim($path, '/');
}
