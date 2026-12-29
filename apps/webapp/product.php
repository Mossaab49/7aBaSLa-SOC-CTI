<?php
require __DIR__ . '/inc/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require __DIR__ . '/inc/header.php';
    echo '<h1>Product not found</h1>';
    require __DIR__ . '/inc/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login();
    check_csrf();
    $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
    $comment = trim((string) ($_POST['comment'] ?? ''));
    if ($comment !== '' && mb_strlen($comment) <= 1000) {
        $ins = db()->prepare('INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)');
        $ins->execute([$id, $user['id'], $rating, $comment]);
        flash('Thank you, your review is online.');
    } else {
        flash('The review must be between 1 and 1000 characters.');
    }
    header('Location: product.php?id=' . $id);
    exit;
}

$rev = db()->prepare('SELECT r.rating, r.comment, r.created_at, u.username
                      FROM reviews r JOIN users u ON u.id = r.user_id
                      WHERE r.product_id = ? ORDER BY r.created_at DESC');
$rev->execute([$id]);
$reviews = $rev->fetchAll();

$pageTitle = $product['name'];
require __DIR__ . '/inc/header.php';
?>
<p><a href="index.php">← Back to products</a></p>
<h1><?= e($product['name']) ?></h1>
<p><span class="tag"><?= e($product['category']) ?></span></p>
<p><?= e($product['description']) ?></p>
<p class="price"><?= money((float) $product['price']) ?> · <?= (int) $product['stock'] ?> in stock</p>

<h2>Reviews</h2>
<?php foreach ($reviews as $r): ?>
    <div class="review">
        <strong><?= e($r['username']) ?></strong> · <?= str_repeat('★', (int) $r['rating']) ?> · <small><?= e($r['created_at']) ?></small>
        <!-- [FAILLE-POSSIBLE] XSS stocké (T1189) : afficher le commentaire sans e(). -->
        <p><?= nl2br(e($r['comment'])) ?></p>
    </div>
<?php endforeach; ?>
<?php if (!$reviews): ?><p>No review yet.</p><?php endif; ?>

<?php if (current_user()): ?>
    <h3>Write a review</h3>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Rating
            <select name="rating">
                <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
            </select>
        </label>
        <label>Comment <textarea name="comment" rows="4" maxlength="1000" required></textarea></label>
        <button type="submit">Publish</button>
    </form>
<?php else: ?>
    <p><a href="login.php?next=<?= e(urlencode('product.php?id=' . $id)) ?>">Log in</a> to write a review.</p>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
