<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$id = (int)($_GET['id'] ?? 0);
$order = row('SELECT o.*, u.full_name, u.email, u.avatar FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?', [$id]);
$isStaff = $me['role'] === 'admin';
if (!$order || (!$isStaff && $order['user_id'] != $me['id'])) {
    set_flash('Order not found.', 'error');
    redirect($isStaff ? 'admin_orders.php' : 'orders.php');
}

function chat_messages($orderId, $afterId = 0) {
    return rows('SELECT m.*, u.full_name, u.avatar, u.role FROM order_messages m JOIN users u ON u.id = m.user_id
                 WHERE m.order_id = ? AND m.id > ? ORDER BY m.id', [$orderId, $afterId]);
}

function chat_bubble($m, $me) {
    $mine = $m['user_id'] == $me['id'];
    $who  = $m['role'] === 'admin' ? 'JVI Sales Team' : $m['full_name'];
    return '<div class="msg ' . ($mine ? 'msg-mine' : 'msg-theirs') . '" data-id="' . (int)$m['id'] . '">'
         . '<div class="msg-bubble"><p class="msg-who">' . e($mine ? 'You' : $who) . '</p>'
         . '<p>' . nl2br(e($m['body'])) . '</p>'
         . '<p class="msg-time">' . e(fmt_date($m['created_at'], 'j M, g:i a')) . '</p></div></div>';
}

// Mark the other side's messages as read
function mark_read($order, $me) {
    global $pdo;
    $pdo->prepare('UPDATE order_messages SET is_read = 1 WHERE order_id = ? AND user_id <> ?')->execute([$order['id'], $me['id']]);
}

// Live chat: the page asks for new messages every few seconds
if (isset($_GET['poll'])) {
    header('Content-Type: application/json');
    $new = chat_messages($id, (int)$_GET['poll']);
    mark_read($order, $me);
    $html = '';
    foreach ($new as $m) $html .= chat_bubble($m, $me);
    $fresh = row('SELECT status FROM orders WHERE id = ?', [$id]);
    echo json_encode(['html' => $html, 'last' => $new ? (int)end($new)['id'] : (int)$_GET['poll'], 'status' => order_badge($fresh['status'])]);
    exit;
}

$error = '';
if (check_post()) {
    $action = $_POST['action'] ?? 'message';
    if ($action === 'message') {
        $body = trim($_POST['body'] ?? '');
        if ($body === '' || mb_strlen($body) > 2000) {
            $error = 'Write a message (up to 2000 characters).';
        } else {
            $pdo->prepare('INSERT INTO order_messages (order_id, user_id, body, is_read, created_at) VALUES (?,?,?,?,?)')->execute([$id, $me['id'], $body, 0, now()]);
            $pdo->prepare('UPDATE orders SET updated_at = ? WHERE id = ?')->execute([now(), $id]);
            if (!empty($_POST['ajax'])) { echo 'ok'; exit; }
            redirect('order.php?id=' . $id . '#chat');
        }
    } elseif ($action === 'status' && $isStaff) {
        $status = $_POST['status'] ?? '';
        if ($status === $order['status']) redirect('order.php?id=' . $id);   // nothing changed
        $err = change_order_status($id, $status);
        if ($err) { set_flash($err, 'error'); }
        else {
            $pdo->prepare('INSERT INTO order_messages (order_id, user_id, body, is_read, created_at) VALUES (?,?,?,?,?)')
                ->execute([$id, $me['id'], 'Order status changed to: ' . ORDER_STATUSES[$status] . '.', 0, now()]);
            set_flash('Order updated.');
        }
        redirect('order.php?id=' . $id);
    } elseif ($action === 'cancel' && !$isStaff && $order['status'] === 'pending') {
        change_order_status($id, 'cancelled');
        $pdo->prepare('INSERT INTO order_messages (order_id, user_id, body, is_read, created_at) VALUES (?,?,?,?,?)')
            ->execute([$id, $me['id'], 'I cancelled this order.', 0, now()]);
        set_flash('Your order was cancelled.');
        redirect('order.php?id=' . $id);
    }
}

mark_read($order, $me);
$messages = chat_messages($id);
$lastId = $messages ? (int)end($messages)['id'] : 0;
// In-app payments made for this order (empty if the payments table has not been added yet)
try { $payments = rows("SELECT * FROM payments WHERE order_id = ? AND status = 'successful' ORDER BY id", [$id]); }
catch (PDOException $ex) { $payments = []; }
$product = $order['product_id'] ? row('SELECT * FROM products WHERE id = ?', [$order['product_id']]) : null;

$pageTitle = 'Order #' . $id;
$activeNav = $isStaff ? 'admin' : 'orders';
require 'includes/header.php';
?>
<p><a href="<?= $isStaff ? 'admin_orders.php' : 'orders.php' ?>">← <?= $isStaff ? 'All orders' : 'My orders' ?></a></p>
<div class="section-head"><h1>Order #<?= $id ?></h1><span id="order-status"><?= order_badge($order['status']) ?></span></div>

<div class="order-layout">
  <section class="panel order-summary">
    <?php if ($product): ?><img src="<?= e(product_image($product)) ?>" alt="" class="order-img"><?php endif; ?>
    <h2><?= $product ? '<a href="product.php?id=' . (int)$product['id'] . '">' . e($order['product_name']) . '</a>' : e($order['product_name']) ?></h2>
    <dl class="details">
      <dt>Quantity</dt><dd><?= (int)$order['quantity'] ?> × <?= e(money($order['unit_price'])) ?></dd>
      <dt>Total</dt><dd><strong><?= e(money($order['total'])) ?></strong></dd>
      <dt>Delivery</dt><dd><?= $order['delivery'] === 'delivery' ? 'Deliver to ' . e($order['address']) : 'Pick up from showroom' ?></dd>
      <dt>Payment</dt><dd><?= e(PAYMENT_METHODS[$order['payment_method']] ?? $order['payment_method']) ?></dd>
      <dt>Phone</dt><dd><?= e($order['phone']) ?></dd>
      <?php if ($isStaff): ?><dt>Customer</dt><dd><a href="profile.php?id=<?= (int)$order['user_id'] ?>"><?= e($order['full_name']) ?></a><br><span class="small muted"><?= e($order['email']) ?></span></dd><?php endif; ?>
      <dt>Ordered</dt><dd><?= e(fmt_date($order['created_at'], 'j M Y, g:i a')) ?></dd>
      <?php foreach ($payments as $pay): ?>
        <dt>Paid</dt><dd><?= badge('Paid in app', 'badge-attended') ?><br><span class="small"><?= e(money($pay['amount'])) ?> · <?= e($pay['account']) ?><br>Ref: <strong><?= e($pay['reference']) ?></strong><br><?= e(fmt_date($pay['created_at'], 'j M Y, g:i a')) ?></span></dd>
      <?php endforeach; ?>
    </dl>
    <?php if (!$isStaff && in_array($order['status'], ['pending', 'confirmed'], true)): ?>
      <a href="pay.php?id=<?= $id ?>" class="btn btn-full">Pay now · <?= e(money($order['total'])) ?></a>
    <?php endif; ?>
    <?php if ($isStaff && $payments):
      $lastPay = end($payments);
      $wa = preg_replace('/\D/', '', $order['phone']);
      if (strpos($wa, '232') !== 0) $wa = '232' . ltrim($wa, '0');
      $msg = "Hello " . $order['full_name'] . ", thank you for doing business with Joint Ventures Investment!\n\n"
           . "We have received your payment of " . money($lastPay['amount']) . " for order #" . $id
           . " (" . $order['quantity'] . " x " . $order['product_name'] . ").\n"
           . "Reference: " . $lastPay['reference'] . "\n\n"
           . ($order['delivery'] === 'delivery' ? "We will deliver to " . $order['address'] . " soon." : "Your order will be ready for pickup at our showroom.");
    ?>
      <a href="https://wa.me/<?= $wa ?>?text=<?= rawurlencode($msg) ?>" target="_blank" rel="noopener" class="btn btn-full">Send receipt on WhatsApp</a>
    <?php endif; ?>
    <?php if ($isStaff): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status">
        <label for="status">Update status</label>
        <select id="status" name="status"><?php foreach (ORDER_STATUSES as $k => $label): ?><option value="<?= $k ?>" <?= $order['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
        <button class="btn btn-full">Save status</button>
        <p class="muted small">Stock is reduced when you confirm the order and returned if you cancel it.</p>
      </form>
    <?php elseif ($order['status'] === 'pending'): ?>
      <form method="post" data-confirm="Cancel this order?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="btn btn-outline btn-full">Cancel order</button></form>
    <?php endif; ?>
  </section>

  <section class="panel chat" id="chat">
    <h2>Chat with <?= $isStaff ? e($order['full_name']) : 'our sales team' ?></h2>
    <div class="chat-log" id="chat-log" data-last="<?= $lastId ?>" aria-live="polite">
      <?php foreach ($messages as $m) echo chat_bubble($m, $me); ?>
    </div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="chat-form" id="chat-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="message">
      <label for="body" class="sr-only">Message</label>
      <textarea id="body" name="body" rows="2" maxlength="2000" required placeholder="<?= $isStaff ? 'Reply to the customer…' : 'Ask about delivery, payment or installation…' ?>"></textarea>
      <button class="btn">Send</button>
    </form>
  </section>
</div>

<script>
(function () {
  var log = document.getElementById('chat-log');
  var form = document.getElementById('chat-form');
  var box = document.getElementById('body');
  log.scrollTop = log.scrollHeight;
  function poll() {
    fetch('order.php?id=<?= $id ?>&poll=' + log.dataset.last, {credentials: 'same-origin'})
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.html) { log.insertAdjacentHTML('beforeend', d.html); log.scrollTop = log.scrollHeight; }
        log.dataset.last = d.last;
        document.getElementById('order-status').innerHTML = d.status;
      }).catch(function () {});
  }
  setInterval(poll, 5000);
  // Send without reloading the page
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (!box.value.trim()) return;
    var data = new FormData(form); data.append('ajax', '1');
    fetch('order.php?id=<?= $id ?>', {method: 'POST', body: data, credentials: 'same-origin'})
      .then(function () { box.value = ''; poll(); });
  });
  // Enter sends, Shift+Enter makes a new line
  box.addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter' && !ev.shiftKey) { ev.preventDefault(); form.requestSubmit(); }
  });
})();
</script>
<?php require 'includes/footer.php'; ?>
