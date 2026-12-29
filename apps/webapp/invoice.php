<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT o.*, u.full_name, u.email, u.phone
                       FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();

// [FAILLE-POSSIBLE] IDOR (accès à la facture d'un autre client, T1190) :
// enlever la vérification « propriétaire ou admin » ci-dessous.
if (!$order || ((int) $order['user_id'] !== (int) $user['id'] && $user['role'] !== 'admin')) {
    if ($order) {
        app_log('access_denied', ['user' => $user['username'], 'page' => 'invoice.php', 'order' => $id]);
    }
    http_response_code(404);
    $pageTitle = 'Not found';
    require __DIR__ . '/inc/header.php';
    echo '<h1>Invoice not found</h1>';
    require __DIR__ . '/inc/footer.php';
    exit;
}

$items = db()->prepare('SELECT p.name, i.quantity, i.unit_price
                        FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ?');
$items->execute([$id]);
$lines = $items->fetchAll();
$total = 0.0;

$pageTitle = 'Invoice #' . $id;
require __DIR__ . '/inc/header.php';
?>
<h1>Invoice #<?= (int) $order['id'] ?></h1>
<p>
    <strong><?= e($order['full_name']) ?></strong><br>
    <?= e($order['email']) ?> · <?= e($order['phone']) ?><br>
    <?= e($order['address']) ?><br>
    Card ending in <?= e($order['card_last4']) ?> · <?= e($order['created_at']) ?> · <?= e($order['status']) ?>
</p>
<table>
    <tr><th>Product</th><th>Qty</th><th>Unit price</th><th>Line total</th></tr>
    <?php foreach ($lines as $l): $lineTotal = $l['quantity'] * $l['unit_price']; $total += $lineTotal; ?>
        <tr>
            <td><?= e($l['name']) ?></td>
            <td><?= (int) $l['quantity'] ?></td>
            <td><?= money((float) $l['unit_price']) ?></td>
            <td><?= money((float) $lineTotal) ?></td>
        </tr>
    <?php endforeach; ?>
    <tr><th colspan="3">Total</th><th><?= money($total) ?></th></tr>
</table>
<?php require __DIR__ . '/inc/footer.php'; ?>
