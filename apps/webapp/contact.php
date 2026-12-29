<?php
require __DIR__ . '/inc/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $body = trim((string) ($_POST['body'] ?? ''));

    if ($name === '' || $subject === '' || $body === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || mb_strlen($body) > 2000 || mb_strlen($subject) > 150 || mb_strlen($name) > 100) {
        flash('Please fill every field with a valid email (message: 2000 characters max).');
    } else {
        $ins = db()->prepare('INSERT INTO messages (name, email, subject, body) VALUES (?, ?, ?, ?)');
        $ins->execute([$name, $email, $subject, $body]);
        flash('Thank you, our team will answer soon.');
    }
    header('Location: contact.php');
    exit;
}

$me = current_user();
$pageTitle = 'Contact';
require __DIR__ . '/inc/header.php';
?>
<h1>Contact us</h1>
<p>A question about an order? Send us a message. The administrator reads every message.</p>
<form method="post" class="form narrow">
    <?= csrf_field() ?>
    <label>Name <input type="text" name="name" maxlength="100" value="<?= e($me['full_name'] ?? '') ?>" required></label>
    <label>Email <input type="email" name="email" value="<?= e($me['email'] ?? '') ?>" required></label>
    <label>Subject <input type="text" name="subject" maxlength="150" required></label>
    <label>Message <textarea name="body" rows="5" maxlength="2000" required></textarea></label>
    <button type="submit">Send</button>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
