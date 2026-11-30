<?php
require_once 'includes/auth.php';
$pageTitle = 'Home';
$activeNav = 'home';

$stats = [
    'members'   => $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn(),
    'events'    => $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn(),
    'resources' => $pdo->query("SELECT COUNT(*) FROM resources")->fetchColumn(),
    'mentors'   => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'mentor' AND is_active = 1")->fetchColumn(),
];
$featured = $pdo->query('SELECT * FROM products WHERE is_featured = 1 ORDER BY category, name LIMIT 4')->fetchAll();
$stmt = $pdo->prepare('SELECT * FROM events WHERE starts_at >= ? ORDER BY starts_at LIMIT 3');
$stmt->execute([now()]);
$upcoming = $stmt->fetchAll();

require 'includes/header.php';
?>
<section class="hero hero-split">
  <div>
    <p class="eyebrow">Electrical products &amp; money transfers across Sierra Leone</p>
    <h1>Power your home. Send money home. Grow with us.</h1>
    <p class="lead"><?= e(ORG_NAME) ?> sells and installs genuine electrical products and runs fast, affordable money transfers. Our platform brings customers, agents and technicians together for product demos, training, guides and mentoring.</p>
    <div class="hero-actions">
      <?php if (is_logged_in()): ?>
        <a href="dashboard.php" class="btn">Go to my dashboard</a>
      <?php else: ?>
        <a href="products.php" class="btn">Browse products</a>
        <a href="register.php" class="btn btn-outline">Create an account</a>
        <a href="login.php" class="btn btn-outline">Log in</a>
      <?php endif; ?>
    </div>
  </div>
  <img src="assets/logo.png" alt="<?= e(ORG_NAME) ?> logo" class="hero-logo">
</section>

<section class="stat-row" aria-label="Joint Ventures Investment in numbers">
  <div class="stat"><strong><?= (int)$stats['members'] ?></strong><span>members</span></div>
  <div class="stat"><strong><?= (int)$stats['events'] ?></strong><span>events &amp; workshops</span></div>
  <div class="stat"><strong><?= (int)$stats['resources'] ?></strong><span>learning resources</span></div>
  <div class="stat"><strong><?= (int)$stats['mentors'] ?></strong><span>mentors</span></div>
</section>

<section id="about" class="section">
  <h2>Who we are</h2>
  <div class="panels">
    <div class="panel">
      <h3>Mission</h3>
      <p>To power homes and connect families with genuine electrical products, safe installation and fast, affordable money transfers.</p>
    </div>
    <div class="panel">
      <h3>Vision</h3>
      <p>A Sierra Leone where every home has reliable power and every family can send and receive money safely.</p>
    </div>
    <div class="panel">
      <h3>What we offer</h3>
      <ul class="tick-list">
        <li>Product demos for solar, generators and appliances</li>
        <li>Electrical safety and money transfer training</li>
        <li>A library of product manuals and guides</li>
        <li>Customer forum and 1-to-1 mentoring for new agents</li>
      </ul>
    </div>
  </div>
</section>

<section class="section">
  <div class="section-head">
    <h2>Featured products</h2>
    <a href="products.php">See all products</a>
  </div>
  <div class="product-grid">
    <?php foreach ($featured as $p): ?>
      <article class="product-card">
        <a href="product.php?id=<?= (int)$p['id'] ?>" class="product-img"><img src="<?= e(product_image($p)) ?>" alt="<?= e($p['name']) ?>" loading="lazy"></a>
        <div class="product-body">
          <p class="small muted"><?= e($p['category']) ?></p>
          <h3><a href="product.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h3>
          <p class="price"><?= e(money($p['price'])) ?></p>
          <p><?= stock_badge($p['stock']) ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php if (!$featured): ?><p class="muted">Products will be listed here soon.</p><?php endif; ?>
</section>

<section class="section">
  <div class="section-head">
    <h2>Upcoming events</h2>
    <a href="events.php">See all events</a>
  </div>
  <div class="cards">
    <?php foreach ($upcoming as $ev): ?>
      <article class="card">
        <div class="date-chip"><span><?= e(fmt_date($ev['starts_at'], 'M')) ?></span><strong><?= e(fmt_date($ev['starts_at'], 'j')) ?></strong></div>
        <div>
          <?= badge(ucfirst($ev['type']), 'badge-' . $ev['type']) ?>
          <h3><?= e($ev['title']) ?></h3>
          <p class="muted"><?= e($ev['location']) ?></p>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$upcoming): ?><p class="muted">New events will be announced soon.</p><?php endif; ?>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
