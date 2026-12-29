<?php
require __DIR__ . '/inc/bootstrap.php';

$q = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));

// [FAILLE-POSSIBLE] Recherche : requête préparée ici. Pour une injection SQL (T1190),
// on remplacera la requête préparée par une concaténation de $q.
$sql = 'SELECT id, name, category, description, price, stock FROM products WHERE 1 = 1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (name LIKE ? OR description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($category !== '') {
    $sql .= ' AND category = ?';
    $params[] = $category;
}
$sql .= ' ORDER BY name';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = db()->query('SELECT DISTINCT category FROM products ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Products';
require __DIR__ . '/inc/header.php';
?>
<h1>Products</h1>

<form class="search" method="get" action="index.php">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search a product">
    <select name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat) ?>" <?= $cat === $category ? 'selected' : '' ?>><?= e($cat) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Search</button>
</form>

<?php if ($q !== ''): ?>
    <!-- [FAILLE-POSSIBLE] XSS réfléchi (T1189) : afficher $q sans e(). -->
    <p>Results for « <?= e($q) ?> » : <?= count($products) ?></p>
<?php endif; ?>

<div class="grid">
    <?php foreach ($products as $p): ?>
        <article class="card">
            <span class="tag"><?= e($p['category']) ?></span>
            <h2><a href="product.php?id=<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a></h2>
            <p><?= e($p['description']) ?></p>
            <p class="price"><?= money((float) $p['price']) ?></p>
        </article>
    <?php endforeach; ?>
    <?php if (!$products): ?><p>No product found.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
