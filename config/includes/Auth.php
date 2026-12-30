<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $sessionStorage = getenv('SMS_SESSION_STORAGE');
    if ($sessionStorage === false || $sessionStorage === '') {
        $sessionStorage = getenv('VERCEL') === '1' ? 'database' : 'files';
    }

    if (!in_array($sessionStorage, ['files', 'database'], true)) {
        http_response_code(500);
        exit('SMS_SESSION_STORAGE must be set to "files" or "database".');
    }

    if ($sessionStorage === 'database') {
        require_once __DIR__ . '/DatabaseSessionHandler.php';
        session_set_save_handler(new DatabaseSessionHandler($pdo), true);
    }

    $isHttps = (
        isset($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== '' &&
        strtolower((string)$_SERVER['HTTPS']) !== 'off'
    ) || getenv('VERCEL') === '1';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function profile_image_storage_mode(): string
{
    $storage = getenv('SMS_PROFILE_IMAGE_STORAGE');
    if ($storage === false || $storage === '') {
        return getenv('VERCEL') === '1' ? 'database' : 'local';
    }

    if (!in_array($storage, ['local', 'database'], true)) {
        http_response_code(500);
        exit('SMS_PROFILE_IMAGE_STORAGE must be set to "local" or "database".');
    }

    return $storage;
}

// Check whether a user is logged in
function require_login(bool $allowPasswordChange = false): void {
    global $pdo;

    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }

    $stmt = $pdo->prepare(
        "SELECT must_change_password
         FROM users
         WHERE id = ? AND status = 'active'"
    );
    $stmt->execute([(int)$_SESSION['user']['id']]);
    $mustChangePassword = $stmt->fetchColumn();

    if ($mustChangePassword === false) {
        $_SESSION = [];
        header('Location: login.php');
        exit;
    }

    $_SESSION['user']['must_change_password'] = (int)$mustChangePassword;

    if ($mustChangePassword && !$allowPasswordChange) {
        header('Location: changePassword.php');
        exit;
    }
}

// Check user role
function require_role(string ...$roles): void {

    require_login();

    if (!in_array($_SESSION['user']['role'], $roles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }
}

// Get current user
function current_user(): array {

    return $_SESSION['user'] ?? [];
}

// Generate CSRF security token
function csrf_token(): string {

    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

// Verify CSRF token
function verify_csrf(): void {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (!hash_equals(
            $_SESSION['csrf'] ?? '',
            $_POST['csrf'] ?? ''
        )) {
            http_response_code(419);
            exit('Invalid security token.');
        }
    }
}

// Protect displayed text against HTML injection
function h(?string $value): string {

    return htmlspecialchars(
        $value ?? '',
        ENT_QUOTES,
        'UTF-8'
    );
}
