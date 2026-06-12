<?php
// ─── DB Configuration ─────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'George2024'); 
define('DB_NAME', 'mku_tutor');

define('APP_NAME', 'MT. Kenya University');
define('APP_SHORT', 'MKU');
define('SESSION_TIMEOUT', 3600);

// ─── Connection ───────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// ─── Session Start ────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: /index.php');
        exit;
    }
}

function currentUser(): array {
    return $_SESSION['user'] ?? [];
}

function currentRole(): string {
    return $_SESSION['role'] ?? '';
}

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function initials(string $name): string {
    $parts = explode(' ', trim($name));
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= strtoupper($p[0] ?? '');
    }
    return $out ?: 'U';
}

function formatKsh(float $amount): string {
    return 'KSh ' . number_format($amount, 0, '.', ',');
}

function jsonResponse(array $data, int $status = 200): void {
    // Discard any PHP notices/warnings that may have been buffered
    if (ob_get_level()) {
        $buffered = ob_get_clean();
        // Log buffered output if non-empty so developers can debug
        if ($buffered && trim($buffered) !== '') {
            error_log('[API buffered output] ' . strip_tags($buffered));
        }
    }
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function csrf(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function verifyCsrf(): void {
    $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        jsonResponse(['error' => 'Invalid CSRF token'], 403);
    }
}

// ─── Daraja / M-Pesa Configuration ────────────────────────────
// Sandbox credentials — replace with live keys in production
define('MPESA_CONSUMER_KEY',    'your_consumer_key_here');
define('MPESA_CONSUMER_SECRET', 'your_consumer_secret_here');
define('MPESA_SHORTCODE',       '174379');          // Safaricom sandbox till
define('MPESA_PASSKEY',         'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919');
define('MPESA_CALLBACK_URL',    'https://yourdomain.ac.ke/api/mpesa_callback.php');
define('MPESA_ENV',             'sandbox');         // 'sandbox' or 'live'
