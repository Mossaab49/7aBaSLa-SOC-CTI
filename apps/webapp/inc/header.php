<?php
/** @var string $pageTitle défini par la page avant l'include */
$me = current_user();
$message = flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? '') !== '' ? $pageTitle . ' · ' . APP_NAME : APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php"><?= e(APP_NAME) ?></a>
    <nav>
        <a href="index.php">Products</a>
        <a href="contact.php">Contact</a>
        <?php if ($me): ?>
            <a href="account.php">My orders</a>
            <a href="profile.php">Profile</a>
            <?php if ($me['role'] === 'admin'): ?><a href="admin.php">Admin</a><?php endif; ?>
            <a href="logout.php">Log out (<?= e($me['username']) ?>)</a>
        <?php else: ?>
            <a href="login.php">Log in</a>
        <?php endif; ?>
    </nav>
</header>
<main>
<?php if ($message): ?><p class="flash"><?= e($message) ?></p><?php endif; ?>
