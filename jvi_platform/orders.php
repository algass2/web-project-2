<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
if ($me['role'] === 'admin') redirect('admin_orders.php');

$orders = rows('SELECT o.*,
    (SELECT COUNT(*) FROM order_messages m WHERE m.order_id = o.id AND m.user_id <> ? AND m.is_read = 0) AS unread,
    (SELECT body FROM order_messages m WHERE m.order_id = o.id ORDER BY m.id DESC LIMIT 1) AS last_message
    FROM orders o WHERE o.user_id = ? ORDER BY o.updated_at DESC', [$me['id'], $me['id']]);

$pageTitle = 'My orders';
$activeNav = 'orders';
require 'includes/header.php';
?>
<div class="section-head"><h1>My orders</h1><a href="products.php" class="btn btn-sm">Shop products</a></div>
<p class="muted">Every order has its own chat with our sales team. Open an order to see replies, payment details and delivery updates.</p>

<div class="order-list">
  <?php foreach ($orders as $o): ?>
    <a class="order-row" href="order.php?id=<?= (int)$o['id'] ?>#chat">
      <div>
        <strong>#<?= (int)$o['id'] ?> · <?= e($o['product_name']) ?></strong> <span class="muted">× <?= (int)$o['quantity'] ?></span>
        <p class="muted small"><?= e(mb_strimwidth($o['last_message'] ?? '', 0, 90, '…')) ?></p>
      </div>
      <div class="order-row-meta">
        <?= order_badge($o['status']) ?>
        <?php if ($o['unread']): ?><span class="badge badge-match"><?= (int)$o['unread'] ?> new</span><?php endif; ?>
        <span class="price"><?= e(money($o['total'])) ?></span>
      </div>
    </a>
  <?php endforeach; ?>
</div>
<?php if (!$orders): ?><p class="muted">You have not ordered anything yet. <a href="products.php">Browse our products</a>.</p><?php endif; ?>
<?php require 'includes/footer.php'; ?>
