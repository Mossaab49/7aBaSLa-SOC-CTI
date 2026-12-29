<?php
// Chargé en premier par chaque page : configuration, base de données, session, fonctions communes.

declare(strict_types=1);

const APP_NAME = '7aBaSLa Store';
const DB_PATH = __DIR__ . '/../data/app.db';
const UPLOAD_DIR = __DIR__ . '/../uploads';
const MAX_UPLOAD_BYTES = 2 * 1024 * 1024; // 2 Mo

ini_set('display_errors', '0');   // les erreurs vont dans webapp_error.log (lu par Wazuh)
ini_set('log_errors', '1');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_name('STORESESSID');
session_start();

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

// Échappe un texte avant de l'afficher dans le HTML (protège contre le XSS).
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '-';
}

// Écrit une ligne dans webapp_error.log, au format « webapp: event=... key=value ».
// Ces lignes serviront aux règles Wazuh personnalisées.
function app_log(string $event, array $fields = []): void
{
    $parts = ['event=' . $event, 'ip=' . client_ip()];
    foreach ($fields as $key => $value) {
        $parts[] = $key . '=' . preg_replace('/\s+/', '_', (string) $value);
    }
    error_log('webapp: ' . implode(' ', $parts));
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = false;
    if ($user === false) {
        $stmt = db()->prepare('SELECT id, username, full_name, email, phone, role, avatar, created_at FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        header('Location: login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'index.php'));
        exit;
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        app_log('access_denied', ['user' => $user['username'], 'page' => basename($_SERVER['SCRIPT_NAME'])]);
        http_response_code(403);
        exit('403 Forbidden');
    }
    return $user;
}

// Jeton CSRF : prouve qu'un formulaire vient bien de notre site.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        app_log('csrf_failed', ['page' => basename($_SERVER['SCRIPT_NAME'])]);
        http_response_code(400);
        exit('400 Bad Request');
    }
}

function flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $value = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $value;
}

function money(float $amount): string
{
    return number_format($amount, 2, '.', ' ') . ' MAD';
}
