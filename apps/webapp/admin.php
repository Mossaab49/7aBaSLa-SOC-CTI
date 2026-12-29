<?php
require __DIR__ . '/inc/bootstrap.php';
$admin = require_admin();

$users = db()->query('SELECT id, username, full_name, email, role, created_at FROM users ORDER BY id')->fetchAll();
$orders = db()->query('SELECT o.id, u.username, o.status, o.created_at, SUM(i.quantity * i.unit_price) AS total
                       FROM orders o JOIN users u ON u.id = o.user_id JOIN order_items i ON i.order_id = o.id
                       GROUP BY o.id ORDER BY o.created_at DESC')->fetchAll();
$messages = db()->query('SELECT name, email, subject, body, created_at FROM messages ORDER BY created_at DESC')->fetchAll();

$pageTitle = 'Admin';
require __DIR__ . '/inc/header.php';
?>
<h1>Administration</h1>

<h2>Customers and accounts</h2>
<table>
    <tr><th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><?= (int) $u['id'] ?></td><td><?= e($u['username']) ?></td><td><?= e($u['full_name']) ?></td>
            <td><?= e($u['email']) ?></td><td><?= e($u['role']) ?></td><td><?= e($u['created_at']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2>Orders</h2>
<table>
    <tr><th>Order</th><th>Customer</th><th>Status</th><th>Date</th><th>Total</th></tr>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td><a href="invoice.php?id=<?= (int) $o['id'] ?>">#<?= (int) $o['id'] ?></a></td>
            <td><?= e($o['username']) ?></td><td><?= e($o['status']) ?></td>
            <td><?= e($o['created_at']) ?></td><td><?= money((float) $o['total']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2>Contact messages</h2>
<?php foreach ($messages as $m): ?>
    <div class="review">
        <strong><?= e($m['subject']) ?></strong> · <?= e($m['name']) ?> &lt;<?= e($m['email']) ?>&gt; · <small><?= e($m['created_at']) ?></small>
        <!-- [FAILLE-POSSIBLE] XSS stocké visant l'admin (vol de session, T1539) : afficher le message sans e(). -->
        <p><?= nl2br(e($m['body'])) ?></p>
    </div>
<?php endforeach; ?>
<?php if (!$messages): ?><p>No message.</p><?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
