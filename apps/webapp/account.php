<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_login();

$stmt = db()->prepare('SELECT o.id, o.status, o.created_at,
                              SUM(i.quantity * i.unit_price) AS total
                       FROM orders o JOIN order_items i ON i.order_id = o.id
                       WHERE o.user_id = ?
                       GROUP BY o.id ORDER BY o.created_at DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'My orders';
require __DIR__ . '/inc/header.php';
?>
<h1>My orders</h1>
<?php if (!$orders): ?>
    <p>You have no order yet.</p>
<?php else: ?>
    <table>
        <tr><th>Order</th><th>Date</th><th>Status</th><th>Total</th><th></th></tr>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td>#<?= (int) $o['id'] ?></td>
                <td><?= e($o['created_at']) ?></td>
                <td><?= e($o['status']) ?></td>
                <td><?= money((float) $o['total']) ?></td>
                <td><a href="invoice.php?id=<?= (int) $o['id'] ?>">Invoice</a></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
