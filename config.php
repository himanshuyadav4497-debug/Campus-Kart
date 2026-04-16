<?php
// ============================================================
//  config.php  — Database connection & global settings
//  Edit DB_HOST, DB_USER, DB_PASS to match your server.
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'campus_kart');
define('DB_USER', 'root');          // change to your MySQL user
define('DB_PASS', '');              // change to your MySQL password
define('DB_CHARSET', 'utf8mb4');

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);   // 5 MB
define('ALLOWED_TYPES', ['image/jpeg','image/png','image/webp','image/gif']);

define('SITE_NAME', 'Campus Kart');
define('BASE_URL', 'http://localhost/campuskart/');  // change for live server

// ── PDO connection (singleton) ───────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// ── Session helper ───────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) session_start();

function auth(): ?array {
    return $_SESSION['user'] ?? null;
}

function requireLogin(): void {
    if (!auth()) {
        header('Location: login.php'); exit;
    }
}

function requireAdmin(): void {
    $u = auth();
    if (!$u || $u['role'] !== 'admin') {
        header('Location: index.php'); exit;
    }
}

// ── Flash messages ───────────────────────────────────────────
function flash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function getFlash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ── CSRF ─────────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(403); die('CSRF validation failed.');
    }
}
