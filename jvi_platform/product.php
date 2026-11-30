<?php
require_once 'includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
$p = row('SELECT * FROM products WHERE id = ?', [$id]);
if (!$p) { set_flash('Product not found.', 'error'); redirect('products.php'); }

// Place an order: creates the order and opens a chat with the sales team
$errors = [];
$buy = ['quantity' => 1, 'delivery' => 'pickup', 'address' => '', 'phone' => '', 'payment_method' => 'cash', 'note' => ''];
if (check_post()) {
    require_login();
    $me = current_user();
    $buy = [
        'quantity'       => (int)($_POST['quantity'] ?? 1),
        'delivery'       => $_POST['delivery'] ?? 'pickup',
        'address'        => trim($_POST['address'] ?? ''),
        'phone'          => trim($_POST['phone'] ?? ''),
        'payment_method' => $_POST['payment_method'] ?? '',
        'note'           => trim($_POST['note'] ?? ''),
    ];
    if ($p['stock'] <= 0) $errors[] = 'Sorry, this product is out of stock.';
    elseif ($buy['quantity'] < 1 || $buy['quantity'] > $p['stock']) $errors[] = 'Choose a quantity between 1 and ' . (int)$p['stock'] . '.';
    if (!in_array($buy['delivery'], ['pickup', 'delivery'], true)) $errors[] = 'Choose pickup or delivery.';
    if ($buy['delivery'] === 'delivery' && $buy['address'] === '') $errors[] = 'Enter the delivery address.';
    if (!preg_match('/^[0-9 +()-]{7,20}$/', $buy['phone'])) $errors[] = 'Enter a valid phone number so we can contact you.';
    if (!isset(PAYMENT_METHODS[$buy['payment_method']])) $errors[] = 'Choose a payment method.';
    if (mb_strlen($buy['note']) > 1000) $errors[] = 'Keep your message under 1000 characters.';

    if (!$errors) {
        $total = $p['price'] * $buy['quantity'];
        $pdo->prepare('INSERT INTO orders (user_id, product_id, product_name, quantity, unit_price, total, delivery, address, phone, payment_method, status, stock_taken, created_at, updated_at)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$me['id'], $p['id'], $p['name'], $buy['quantity'], $p['price'], $total, $buy['delivery'],
                       $buy['delivery'] === 'delivery' ? $buy['address'] : null, $buy['phone'], $buy['payment_method'], 'pending', 0, now(), now()]);
        $orderId = $pdo->lastInsertId();
        $first = 'New order: ' . $buy['quantity'] . ' × ' . $p['name'] . ' (' . money($total) . '), '
               . ($buy['delivery'] === 'delivery' ? 'delivery to ' . $buy['address'] : 'pickup from showroom')
               . ', paying by ' . PAYMENT_METHODS[$buy['payment_method']] . '.'
               . ($buy['note'] !== '' ? "\n\n" . $buy['note'] : '');
        $pdo->prepare('INSERT INTO order_messages (order_id, user_id, body, is_read, created_at) VALUES (?,?,?,?,?)')
            ->execute([$orderId, $me['id'], $first, 0, now()]);
        set_flash('Order sent! Our sales team will confirm it here in the chat.');
        redirect('order.php?id=' . $orderId);
    }
}

$related = rows('SELECT * FROM products WHERE category = ? AND id <> ? ORDER BY is_featured DESC, name LIMIT 3', [$p['category'], $id]);

// Forum topic that best matches this product
$topicMap = ['Solar & Inverters' => 'Solar & Inverters', 'Generators' => 'Generators', 'Home Appliances' => 'Appliances', 'Wiring & Cables' => 'Wiring & Installation', 'Lighting' => 'Appliances'];
$askUrl = 'forum.php?ask=' . urlencode($p['name']) . '&topic=' . urlencode($topicMap[$p['category']] ?? 'General') . '#new';

$pageTitle = $p['name'];
$activeNav = 'products';
require 'includes/header.php';
?>
<p><a href="products.php">← All products</a></p>
<div class="product-detail">
  <div class="product-img product-img-lg"><img src="<?= e(product_image($p)) ?>" alt="<?= e($p['name']) ?>"></div>
  <div>
    <p class="small muted"><a href="products.php?category=<?= urlencode($p['category']) ?>"><?= e($p['category']) ?></a></p>
    <h1><?= e($p['name']) ?></h1>
    <p class="price price-lg"><?= e(money($p['price'])) ?></p>
    <p><?= stock_badge($p['stock']) ?></p>
    <p><?= nl2br(e($p['description'])) ?></p>
    <div class="panel" id="buy">
      <h2>Buy now</h2>
      <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <?php if ($p['stock'] <= 0): ?>
        <p class="muted">This product is out of stock right now.</p>
        <?php if (is_logged_in()): ?><a href="<?= e($askUrl) ?>" class="btn btn-outline">Ask when it will be back</a><?php endif; ?>
      <?php elseif (!is_logged_in()): ?>
        <p>Create a free account or log in to order and chat with our sales team.</p>
        <a href="register.php" class="btn">Create an account</a>
        <a href="login.php" class="btn btn-outline">Log in</a>
      <?php else: ?>
        <form method="post" action="product.php?id=<?= (int)$p['id'] ?>#buy">
          <?= csrf_field() ?>
          <div class="form-grid">
            <div><label for="quantity">Quantity</label><input type="number" id="quantity" name="quantity" min="1" max="<?= (int)$p['stock'] ?>" value="<?= (int)$buy['quantity'] ?>" required></div>
            <div><label for="phone">Phone number</label><input type="tel" id="phone" name="phone" value="<?= e($buy['phone']) ?>" placeholder="e.g. 076 123 456" required></div>
          </div>
          <fieldset class="chips">
            <legend>Pickup or delivery</legend>
            <label class="chip"><input type="radio" name="delivery" value="pickup" <?= $buy['delivery'] === 'pickup' ? 'checked' : '' ?>> Pick up from showroom</label>
            <label class="chip"><input type="radio" name="delivery" value="delivery" <?= $buy['delivery'] === 'delivery' ? 'checked' : '' ?>> Deliver to me</label>
          </fieldset>
          <label for="address">Delivery address <span class="muted">(only for delivery)</span></label>
          <input type="text" id="address" name="address" maxlength="255" value="<?= e($buy['address']) ?>">
          <label for="payment_method">Payment method</label>
          <select id="payment_method" name="payment_method"><?php foreach (PAYMENT_METHODS as $k => $label): ?><option value="<?= $k ?>" <?= $buy['payment_method'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
          <label for="note">Message to our sales team <span class="muted">(optional)</span></label>
          <textarea id="note" name="note" rows="2" placeholder="e.g. Can you also install it?"><?= e($buy['note']) ?></textarea>
          <p class="muted small">Total: <strong id="order-total"><?= e(money($p['price'] * $buy['quantity'])) ?></strong>. You pay after our team confirms the order in the chat.</p>
          <button class="btn btn-full">Place order &amp; open chat</button>
        </form>
        <p class="small"><a href="<?= e($askUrl) ?>">Or ask a question in the community forum</a></p>
        <script>
        document.getElementById('quantity').addEventListener('input', function () {
          var total = (<?= json_encode((float)$p['price']) ?> * (parseInt(this.value, 10) || 0));
          document.getElementById('order-total').textContent = <?= json_encode(CURRENCY . ' ') ?> + total.toLocaleString('en-GB', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        });
        </script>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($related): ?>
<section class="section">
  <h2>More in <?= e($p['category']) ?></h2>
  <div class="product-grid">
    <?php foreach ($related as $r): ?>
      <article class="product-card">
        <a href="product.php?id=<?= (int)$r['id'] ?>" class="product-img"><img src="<?= e(product_image($r)) ?>" alt="<?= e($r['name']) ?>" loading="lazy"></a>
        <div class="product-body">
          <h3><a href="product.php?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a></h3>
          <p class="price"><?= e(money($r['price'])) ?></p>
          <p><?= stock_badge($r['stock']) ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
