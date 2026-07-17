<?php
date_default_timezone_set('Africa/Accra');

// ============================================
//  DATABASE CONFIGURATION — Edit these!
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'church-system2');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'Grace Church');
define('CURRENCY', 'GH₵');

// ============================================
//  AUTO-DETECT BASE URL
//  Works on XAMPP, InfinityFree, Hostinger etc
// ============================================
function getBaseUrl(): string {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'];
    $script   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    // Find the root folder (where index.php lives)
    if (strpos($script, '/pages/') !== false) {
        $dir = dirname(dirname($script));
    } else {
        $dir = dirname($script);
    }
    $dir = rtrim($dir, '/');
    return $protocol . '://' . $host . $dir;
}

define('BASE_URL', getBaseUrl());

// ============================================
//  DATABASE CONNECTION
// ============================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:30px;color:#c0392b;">
                <h2>Database Connection Failed</h2>
                <p>Please check your database settings in <strong>includes/config.php</strong></p>
                <p><em>' . htmlspecialchars($e->getMessage()) . '</em></p>
            </div>');
        }
    }
    return $pdo;
}

// ============================================
//  SESSION & AUTH
// ============================================
function requireLogin(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

function isLoggedIn(): bool {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return !empty($_SESSION['admin_id']);
}

// ============================================
//  HELPERS
// ============================================
function fmtMoney(float $n): string {
    return CURRENCY . number_format($n, 0, '.', ',');
}

function fmtDate(string $d): string {
    return date('d M Y', strtotime($d));
}

function generateReceiptNo(): string {
    return 'RCP-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}

function generateMemberNo(): string {
    return 'GCM-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function sanitize(string $s): string {
    return htmlspecialchars(trim($s), ENT_QUOTES, 'UTF-8');
}

function flash(string $msg, string $type = 'success'): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function getFlash(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
