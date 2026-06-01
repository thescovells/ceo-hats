<?php
// config.php - CEO Hats Database Connection & Setup

$is_local_dev = isset($_SERVER['HTTP_HOST']) && (
    in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', 'localhost:8080', '127.0.0.1:8080']) || 
    strpos($_SERVER['HTTP_HOST'], '.local') !== false
);

// Cross-App Isolation: Session configuration
$app_path = '/ceo-hats/';

// If local dev, we might be running on a root port (e.g. 127.0.0.1:8080), so set path to /
$cookie_path = $is_local_dev ? '/' : $app_path;

session_name('ceo_hats_session');
session_set_cookie_params([
    'path' => $cookie_path,
    'secure' => !$is_local_dev,      // secure=false for HTTP local dev testing
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Create connection (Fallback to SQLite for local development)
try {
    if ($is_local_dev) {
        $db_path = __DIR__ . '/data/local_dev.sqlite';
        if (!is_dir(dirname($db_path))) {
            mkdir(dirname($db_path), 0755, true);
        }
        $pdo = new PDO("sqlite:" . $db_path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Auto-create SQLite tables for local testing
        $pdo->exec("CREATE TABLE IF NOT EXISTS `ceo_hats_users` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `email` TEXT NOT NULL UNIQUE,
            `login_token` TEXT NULL,
            `login_token_expires` DATETIME NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `ceo_hats_decks` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `user_id` INTEGER NOT NULL,
            `deck_id` TEXT NOT NULL UNIQUE,
            `deck_name` TEXT NOT NULL,
            `shared_prov_1` TEXT NULL,
            `shared_prov_2` TEXT NULL,
            `shared_prov_3` TEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Auto-run SQLite migrations for existing databases
        try {
            @$pdo->exec("ALTER TABLE `ceo_hats_decks` ADD COLUMN `shared_prov_1` TEXT NULL");
        } catch (PDOException $e) {}
        try {
            @$pdo->exec("ALTER TABLE `ceo_hats_decks` ADD COLUMN `shared_prov_2` TEXT NULL");
        } catch (PDOException $e) {}
        try {
            @$pdo->exec("ALTER TABLE `ceo_hats_decks` ADD COLUMN `shared_prov_3` TEXT NULL");
        } catch (PDOException $e) {}
        $pdo->exec("CREATE TABLE IF NOT EXISTS `ceo_hats_sessions` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `deck_id` TEXT NOT NULL,
            `session_code` TEXT NOT NULL UNIQUE,
            `status` TEXT NOT NULL DEFAULT 'active',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `ceo_hats_claims` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `session_code` TEXT NOT NULL,
            `card_name` TEXT NOT NULL,
            `team_name` TEXT NOT NULL,
            `claimed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(`session_code`, `card_name`),
            UNIQUE(`session_code`, `team_name`)
        )");
    } else {
        // Load live database settings
        require_once __DIR__ . '/../api/db-config.php';
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
} catch(PDOException $e) {
    die("Database connection failed. Please contact the administrator. Error: " . $e->getMessage());
}

// Master Admins configuration
define('MASTER_ADMINS', ['tscovell@gmail.com']);

function isMasterAdmin($email) {
    return in_array(strtolower($email), MASTER_ADMINS);
}

// Helper function to generate unique IDs for decks
function generateUniqueId($length = 9) {
    return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyz', ceil($length/strlen($x)) )),1,$length);
}
?>
