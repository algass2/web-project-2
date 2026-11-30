<?php
require_once 'includes/auth.php';
// The product catalogue is public: customers can browse without an account

$q        = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? '';
$sort     = $_GET['sort'] ?? 'name';
$inStock  = !empty($_GET['in_stock']);

$where = ['1 = 1'];
$params = [];
if ($q !== '') { $where[] = '(name LIKE ? OR description LIKE ?)'; array_push($params, "%$q%", "%$q%"); }
if (isset(PRODUCT_CATEGORIES[$category])) { $where[] = 'category = ?'; $params[] = $category; }
if ($inStock) $where[] = 'stock > 0';
$orders = ['name' => 'name', 'price_low' => 'price ASC', 'price_high' => 'price DESC'];
$orderBy = $orders[$sort] ?? 'name';

$products = rows('SELECT * FROM products WHERE ' . implode(' AND ', $where) . " ORDER BY $orderBy", $params);
$counts = [];
foreach (rows('SELECT category, COUNT(*) AS n FROM products GROUP BY category') as $c) $counts[$c['category']] = $c['n'];

$pageTitle = 'Products';
$activeNav = 'products';
require 'includes/header.php';
?>
<div class="section-head"><h1>Our products</h1><span class="muted"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?></span></div>
<p class="muted">Genuine electrical products, available at our showrooms in Freetown, Bo, Kenema and Makeni. We also install solar systems and wiring. Prices in New Leones.</p>

<nav class="chip-row" aria-label="Product categories">
  <a href="products.php" class="chip <?= $category === '' ? 'active' : '' ?>">All</a>
  <?php foreach (PRODUCT_CATEGORIES as $cat => $img): ?>
    <a href="products.php?category=<?= urlencode($cat) ?>" class="chip <?= $category === $cat ? 'active' : '' ?>"><?= e($cat) ?> <span class="muted">(<?= (int)($counts[$cat] ?? 0) ?>)</span></a>
  <?php endforeach; ?>
</nav>

<form class="filters" method="get">
  <?php if ($category): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search products" aria-label="Search products">
  <select name="sort" aria-label="Sort">
    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Sort: A–Z</option>
    <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: low to high</option>
    <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
  </select>
  <label class="check"><input type="checkbox" name="in_stock" value="1" <?= $inStock ? 'checked' : '' ?>> In stock only</label>
  <button class="btn">Filter</button>
</form>

<div class="product-grid">
  <?php foreach ($products as $p): ?>
    <article class="product-card">
      <a href="product.php?id=<?= (int)$p['id'] ?>" class="product-img"><img src="<?= e(product_image($p)) ?>" alt="<?= e($p['name']) ?>" loading="lazy"></a>
      <div class="product-body">
        <p class="small muted"><?= e($p['category']) ?></p>
        <h2><a href="product.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h2>
        <p class="price"><?= e(money($p['price'])) ?></p>
        <p><?= stock_badge($p['stock']) ?></p>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php if (!$products): ?><p class="muted">No products match. Try another search or category.</p><?php endif; ?>
<?php require 'includes/footer.php'; ?>
