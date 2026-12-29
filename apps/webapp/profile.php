<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $file = $_FILES['avatar'] ?? null;

    // [FAILLE-POSSIBLE] Envoi de fichier : seuls JPG/PNG vérifiés par leur contenu, nom aléatoire,
    // et PHP désactivé dans uploads/. Pour un dépôt de web shell (T1505.003), on acceptera
    // n'importe quelle extension et on gardera le nom d'origine.
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        flash('Upload failed.');
    } elseif ($file['size'] > MAX_UPLOAD_BYTES) {
        flash('The picture must be smaller than 2 MB.');
    } else {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($allowed[$mime])) {
            app_log('upload_rejected', ['user' => $user['username'], 'name' => basename((string) $file['name']), 'mime' => $mime]);
            flash('Only JPG and PNG pictures are allowed.');
        } else {
            $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
                $upd = db()->prepare('UPDATE users SET avatar = ? WHERE id = ?');
                $upd->execute([$name, $user['id']]);
                app_log('upload_ok', ['user' => $user['username'], 'file' => $name]);
                flash('Profile picture updated.');
            } else {
                flash('Upload failed (check the rights on uploads/).');
            }
        }
    }
    header('Location: profile.php');
    exit;
}

$pageTitle = 'Profile';
require __DIR__ . '/inc/header.php';
?>
<h1>My profile</h1>
<div class="profile">
    <?php if ($user['avatar']): ?>
        <img src="uploads/<?= e($user['avatar']) ?>" alt="Profile picture" class="avatar">
    <?php else: ?>
        <div class="avatar placeholder"><?= e(strtoupper(substr($user['username'], 0, 1))) ?></div>
    <?php endif; ?>
    <dl>
        <dt>Username</dt><dd><?= e($user['username']) ?></dd>
        <dt>Name</dt><dd><?= e($user['full_name']) ?></dd>
        <dt>Email</dt><dd><?= e($user['email']) ?></dd>
        <dt>Phone</dt><dd><?= e($user['phone']) ?></dd>
        <dt>Member since</dt><dd><?= e($user['created_at']) ?></dd>
    </dl>
</div>

<h2>Change my profile picture</h2>
<form method="post" enctype="multipart/form-data" class="form narrow">
    <?= csrf_field() ?>
    <input type="file" name="avatar" accept="image/jpeg,image/png" required>
    <button type="submit">Upload</button>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
