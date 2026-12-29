<?php
require __DIR__ . '/inc/bootstrap.php';

// N'accepte qu'une page locale comme destination après la connexion.
function safe_next(string $next): string
{
    return preg_match('/^[a-z_]+\.php(\?[\w=&%.-]*)?$/i', $next) ? $next : 'index.php';
}

$next = safe_next((string) ($_GET['next'] ?? $_POST['next'] ?? 'index.php'));
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    // [FAILLE-POSSIBLE] Connexion : requête préparée + password_verify. Pour un contournement
    // de l'authentification par injection SQL (T1190), on concaténera $username dans la requête.
    // Pas de limite d'essais : la force brute (T1110) est déjà possible, Wazuh doit la détecter.
    $stmt = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        app_log('login_success', ['user' => $user['username']]);
        header('Location: ' . $next);
        exit;
    }

    app_log('login_failed', ['user' => $username === '' ? '-' : $username]);
    $error = 'Wrong username or password.';
}

$pageTitle = 'Log in';
require __DIR__ . '/inc/header.php';
?>
<h1>Log in</h1>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="form narrow">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Username <input type="text" name="username" autocomplete="username" required autofocus></label>
    <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
    <button type="submit">Log in</button>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
