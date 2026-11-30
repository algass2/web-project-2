<?php
// In-app payment for an order.
// PAYMENT_MODE 'demo' simulates the payment so the project works without a merchant account.
// To take real money, sign up with a Sierra Leone payment provider (e.g. Monime, or Orange Money
// Web Payment for merchants) and replace the marked block below with a call to their API.
require_once 'includes/auth.php';
require_login();

const PAYMENT_MODE = 'demo';
const PAY_METHODS = ['orange_money' => 'Orange Money', 'afrimoney' => 'Afrimoney', 'card' => 'Visa / Mastercard'];
const MERCHANT_NAME   = 'Joint Ventures Investment';
const MERCHANT_ORANGE = '073 445 486';   // your Orange Money number

$me = current_user();
$id = (int)($_GET['id'] ?? 0);
$order = row('SELECT * FROM orders WHERE id = ? AND user_id = ?', [$id, $me['id']]);
if (!$order) { set_flash('Order not found.', 'error'); redirect('orders.php'); }
if (!in_array($order['status'], ['pending', 'confirmed'], true)) {
    set_flash('This order cannot be paid (status: ' . (ORDER_STATUSES[$order['status']] ?? $order['status']) . ').', 'error');
    redirect('order.php?id=' . $id);
}

$errors = [];
$form = ['method' => 'orange_money', 'phone' => $order['phone'], 'card_name' => ''];
if (check_post()) {
    $form['method']    = $_POST['method'] ?? '';
    $form['phone']     = trim($_POST['phone'] ?? '');
    $form['card_name'] = trim($_POST['card_name'] ?? '');
    $cardNo = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    $expiry = trim($_POST['expiry'] ?? '');
    $cvv    = trim($_POST['cvv'] ?? '');

    if (!isset(PAY_METHODS[$form['method']])) $errors[] = 'Choose how you want to pay.';
    if ($form['method'] === 'card') {
        if ($form['card_name'] === '') $errors[] = 'Enter the name on the card.';
        if (strlen($cardNo) < 13 || strlen($cardNo) > 19) $errors[] = 'Enter a valid card number.';
        if (!preg_match('~^(0[1-9]|1[0-2])/(\d{2})$~', $expiry, $m) || mktime(0, 0, 0, (int)$m[1] + 1, 1, 2000 + (int)$m[2]) <= time()) $errors[] = 'Enter a valid expiry date (MM/YY).';
        if (!preg_match('/^\d{3,4}$/', $cvv)) $errors[] = 'Enter the 3-digit security code.';
        $account = '**** ' . substr($cardNo, -4);       // never store the full card number or CVV
    } else {
        $digits = preg_replace('/\D/', '', $form['phone']);
        if (strlen($digits) < 8 || strlen($digits) > 12) $errors[] = 'Enter your mobile money number, e.g. 076 123 456.';
        $account = '****' . substr($digits, -4);
    }

    if (!$errors) {
        // ---- Payment provider call goes here ----
        // Demo mode: the payment always succeeds.
        // Real mode: send the amount and customer number to the provider, wait for the customer
        // to approve on their phone (or for the card to be charged), then continue only if successful.
        $paid = PAYMENT_MODE === 'demo';
        // -----------------------------------------

        if (!$paid) {
            $errors[] = 'The payment was not completed. No money was taken. Please try again.';
        } else {
            // Mark as paid first: this also reserves the stock and fails if it has run out
            $err = change_order_status($id, 'paid');
            if ($err) {
                $errors[] = $err . ' Please chat with our sales team.';
            } else {
                $ref = 'JVI-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $pdo->prepare('INSERT INTO payments (order_id, user_id, amount, method, account, reference, status, created_at) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$id, $me['id'], $order['total'], $form['method'], $account, $ref, 'successful', now()]);
                if ($form['method'] !== 'card') {
                    $pdo->prepare('UPDATE orders SET payment_method = ? WHERE id = ?')->execute([$form['method'], $id]);
                }
                $pdo->prepare('INSERT INTO order_messages (order_id, user_id, body, is_read, created_at) VALUES (?,?,?,?,?)')
                    ->execute([$id, $me['id'], 'Payment of ' . money($order['total']) . ' made in the app with ' . PAY_METHODS[$form['method']] . " ($account). Reference: $ref.", 0, now()]);
                set_flash('Payment successful! Thank you for doing business with Joint Ventures Investment. Your reference is ' . $ref . '. Our team will now prepare your order.');
                redirect('order.php?id=' . $id);
            }
        }
    }
}

$pageTitle = 'Pay for order #' . $id;
$activeNav = 'orders';
require 'includes/header.php';
?>
<p><a href="order.php?id=<?= $id ?>">← Back to order #<?= $id ?></a></p>
<section class="auth-card">
  <h1>Pay for your order</h1>
  <p class="muted"><?= (int)$order['quantity'] ?> × <?= e($order['product_name']) ?></p>
  <p class="price price-lg"><?= e(money($order['total'])) ?></p>
  <div class="panel">
    <p class="small muted">Paying to</p>
    <p><strong><?= e(MERCHANT_NAME) ?></strong><br>Orange Money: <strong><?= e(MERCHANT_ORANGE) ?></strong></p>
  </div>
  <?php if (PAYMENT_MODE === 'demo'): ?>
    <div class="alert alert-success">Demo mode: no real money is taken. This shows how payment will work once the business connects a payment provider.</div>
  <?php endif; ?>
  <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <form method="post" id="pay-form">
    <?= csrf_field() ?>
    <fieldset class="chips">
      <legend>Pay with</legend>
      <?php foreach (PAY_METHODS as $k => $label): ?>
        <label class="chip"><input type="radio" name="method" value="<?= $k ?>" <?= $form['method'] === $k ? 'checked' : '' ?>> <?= e($label) ?></label>
      <?php endforeach; ?>
    </fieldset>

    <div id="momo-fields">
      <label for="phone">Mobile money number</label>
      <input type="tel" id="phone" name="phone" value="<?= e($form['phone']) ?>" placeholder="e.g. 076 123 456">
      <p class="muted small">You will get a prompt on your phone to approve the payment with your PIN. Never share your PIN with anyone.</p>
    </div>

    <div id="card-fields">
      <label for="card_name">Name on card</label>
      <input type="text" id="card_name" name="card_name" value="<?= e($form['card_name']) ?>" autocomplete="cc-name">
      <label for="card_number">Card number</label>
      <input type="text" id="card_number" name="card_number" inputmode="numeric" autocomplete="cc-number" placeholder="1234 5678 9012 3456">
      <div class="form-grid">
        <div><label for="expiry">Expiry (MM/YY)</label><input type="text" id="expiry" name="expiry" inputmode="numeric" autocomplete="cc-exp" placeholder="08/28"></div>
        <div><label for="cvv">Security code</label><input type="password" id="cvv" name="cvv" inputmode="numeric" autocomplete="cc-csc" maxlength="4" placeholder="123"></div>
      </div>
    </div>

    <button class="btn btn-full" id="pay-btn">Pay <?= e(money($order['total'])) ?></button>
  </form>
</section>
<script>
(function () {
  var form = document.getElementById('pay-form');
  function show() {
    var card = form.querySelector('input[name=method]:checked').value === 'card';
    document.getElementById('card-fields').hidden = !card;
    document.getElementById('momo-fields').hidden = card;
  }
  form.querySelectorAll('input[name=method]').forEach(function (r) { r.addEventListener('change', show); });
  show();
  // Stop double payments from double clicks
  form.addEventListener('submit', function () { var b = document.getElementById('pay-btn'); b.disabled = true; b.textContent = 'Processing…'; });
})();
</script>
<?php require 'includes/footer.php'; ?>
