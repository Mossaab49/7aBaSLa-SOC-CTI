<?php
require __DIR__ . '/inc/bootstrap.php';

if ($user = current_user()) {
    app_log('logout', ['user' => $user['username']]);
}
$_SESSION = [];
session_destroy();
header('Location: index.php');
