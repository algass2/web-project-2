<?php
require_once 'includes/auth.php';
require_admin();

$status = $_GET['status'] ?? '';
$where = '1 = 1'; $params = [];
if (isset(ORDER_STATUSES[$status])) { $where = 'o.status = ?'; $params[] = $status; }

$orders = rows("SELECT o.*, u.full_name,
    (SELECT COUNT(*) FROM order_messages m WHERE m.order_id = o.id AND m.user_id = o.user_id AND m.is_read = 0) AS unread
    FROM orders o JOIN users u ON u.id = o.user_id WHERE $where ORDER BY unread > 0 DESC, o.updated_at DESC", $params);
$counts = [];
foreach (rows('SELECT status, COUNT(*) AS n FROM orders GROUP BY status') as $c) $counts[$c['status']] = $c['n'];
$sales = scalar("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status IN ('paid', 'ready', 'completed')");

$pageTitle = 'Orders';
$activeNav = 'admin';
$adminTab = 'orders';
require 'includes/header.php';
require 'includes/admin_nav.php';
?>
<section class="stat-row">
  <div class="stat"><strong><?= (int)($counts['pending'] ?? 0) ?></strong><span>waiting for confirmation</span></div>
  <div class="stat"><strong><?= unread_order_messages() ?></strong><span>unread customer messages</span></div>
  <div class="stat"><strong><?= array_sum($counts) ?></strong><span>orders in total</span></div>
  <div class="stat"><strong><?= e(money($sales)) ?></strong><span>paid sales</span></div>
</section>

<nav class="chip-row" aria-label="Filter by status">
  <a href="admin_orders.php" class="chip <?= $status === '' ? 'active' : '' ?>">All</a>
  <?php foreach (ORDER_STATUSES as $k => $label): ?>
    <a href="?status=<?= $k ?>" class="chip <?= $status === $k ? 'active' : '' ?>"><?= e($label) ?> <span class="muted">(<?= (int)($counts[$k] ?? 0) ?>)</span></a>
  <?php endforeach; ?>
</nav>

<div class="table-wrap">
<table class="data-table">
  <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Delivery</th><th>Payment</th><th>Status</th><th>Chat</th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td><a href="order.php?id=<?= (int)$o['id'] ?>">#<?= (int)$o['id'] ?> · <?= e($o['product_name']) ?></a><br><span class="muted small">× <?= (int)$o['quantity'] ?> · <?= e(fmt_date($o['created_at'], 'j M, g:i a')) ?></span></td>
      <td><?= e($o['full_name']) ?><br><span class="muted small"><?= e($o['phone']) ?></span></td>
      <td><?= e(money($o['total'])) ?></td>
      <td><?= $o['delivery'] === 'delivery' ? 'Delivery' : 'Pickup' ?></td>
      <td><?= e(PAYMENT_METHODS[$o['payment_method']] ?? $o['payment_method']) ?></td>
      <td><?= order_badge($o['status']) ?></td>
      <td><a href="order.php?id=<?= (int)$o['id'] ?>#chat" class="btn btn-sm <?= $o['unread'] ? '' : 'btn-outline' ?>"><?= $o['unread'] ? (int)$o['unread'] . ' new' : 'Open' ?></a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php if (!$orders): ?><p class="muted">No orders yet.</p><?php endif; ?>
<?php require 'includes/footer.php'; ?>
