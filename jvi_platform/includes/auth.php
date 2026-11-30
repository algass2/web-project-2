<?php
// Start a secure session on every page
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,   // JavaScript cannot read the session cookie
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Africa/Freetown');
require_once __DIR__ . '/../config/db.php';

// Organisation details used across the site
const ORG_NAME  = 'Joint Ventures Investment';
const ORG_SHORT = 'JVI';

// Topics members can pick as interests; resources/events/forum use the same list
const TOPICS = ['Solar & Inverters', 'Wiring & Installation', 'Generators', 'Appliances', 'Electrical Safety', 'Money Transfer', 'Mobile Money', 'Customer Service'];
const LEVELS = ['beginner', 'intermediate', 'advanced'];

// Product categories and the default picture used when a product has no uploaded photo
const PRODUCT_CATEGORIES = [
    'Solar & Inverters' => 'solar',
    'Generators'        => 'generator',
    'Home Appliances'   => 'appliance',
    'Wiring & Cables'   => 'cable',
    'Lighting'          => 'lighting',
];
const CURRENCY = 'Le';   // New Leones (SLE)

// Escape output to prevent XSS
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function now() {
    return date('Y-m-d H:i:s');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// The logged-in member's row (cached for the request)
function current_user() {
    global $pdo;
    static $user = null;
    if ($user === null && is_logged_in()) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: false;
    }
    return $user;
}

function is_admin() {
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

// Put this at the top of any page that needs a logged-in user
function require_login() {
    if (!is_logged_in()) {
        set_flash('Log in to continue.', 'error');
        redirect('login.php');
    }
    $u = current_user();
    // Account deleted or deactivated while logged in: end the session
    if (!$u || !$u['is_active']) {
        redirect('logout.php');
    }
}

function require_admin() {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        set_flash('That page is for administrators only.', 'error');
        redirect('dashboard.php');
    }
}

// CSRF protection: a hidden token in every form
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf() {
    $sent = $_POST['csrf'] ?? '';
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

// Reject a POST with a bad token and send the user back
function check_post() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false;
    if (!verify_csrf()) {
        set_flash('Your session expired. Please try again.', 'error');
        redirect($_SERVER['REQUEST_URI']);
    }
    return true;
}

// One-time messages shown after a redirect
function set_flash($msg, $type = 'success') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return is_array($f) ? $f : ['msg' => $f, 'type' => 'success'];
    }
    return null;
}

// Profile picture URL, or null to show initials instead
function avatar_html($user, $size = 'md') {
    $name = $user['full_name'] ?? '?';
    if (!empty($user['avatar']) && file_exists(__DIR__ . '/../uploads/avatars/' . $user['avatar'])) {
        return '<img class="avatar avatar-' . $size . '" src="uploads/avatars/' . e($user['avatar']) . '" alt="' . e($name) . '">';
    }
    $parts = preg_split('/\s+/', trim($name));
    $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    return '<span class="avatar avatar-' . $size . ' avatar-initials" aria-hidden="true">' . e($initials) . '</span>';
}

function interests_of($user) {
    return array_values(array_filter(array_map('trim', explode(',', $user['interests'] ?? ''))));
}

// Builds "?, ?, ?" for an IN (...) clause
function placeholders(array $items) {
    return implode(', ', array_fill(0, count($items), '?'));
}

function fmt_date($dt, $format = 'j M Y') {
    return $dt ? date($format, strtotime($dt)) : '';
}

function badge($text, $kind = '') {
    return '<span class="badge ' . e($kind) . '">' . e($text) . '</span>';
}

// Run a query and return the first column of the first row (e.g. a COUNT)
function scalar($sql, array $params = []) {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

// Run a query and return all rows
function rows($sql, array $params = []) {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Run a query and return one row (or false)
function row($sql, array $params = []) {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

// ---- Product helpers ----
function money($amount) {
    return CURRENCY . ' ' . number_format((float)$amount, 2);
}

// Uploaded photo if there is one, otherwise the category picture
function product_image($p) {
    if (!empty($p['image']) && is_file(__DIR__ . '/../uploads/products/' . $p['image'])) {
        return 'uploads/products/' . rawurlencode($p['image']);
    }
    return 'assets/products/' . (PRODUCT_CATEGORIES[$p['category']] ?? 'appliance') . '.svg';
}

function stock_badge($stock) {
    $stock = (int)$stock;
    if ($stock <= 0) return badge('Out of stock', 'badge-cancelled');
    if ($stock <= 5) return badge('Only ' . $stock . ' left', 'badge-pending');
    return badge('In stock', 'badge-attended');
}

// ---- Orders & chat helpers ----
const PAYMENT_METHODS = [
    'cash'          => 'Cash on pickup / delivery',
    'orange_money'  => 'Orange Money',
    'afrimoney'     => 'Afrimoney',
    'bank_transfer' => 'Bank transfer',
];
const ORDER_STATUSES = [
    'pending'   => 'Waiting for confirmation',
    'confirmed' => 'Confirmed',
    'paid'      => 'Paid',
    'ready'     => 'Ready / out for delivery',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
];

function order_badge($status) {
    $kinds = ['pending' => 'badge-pending', 'confirmed' => 'badge-training', 'paid' => 'badge-attended',
              'ready' => 'badge-workshop', 'completed' => 'badge-accepted', 'cancelled' => 'badge-cancelled'];
    return badge(ORDER_STATUSES[$status] ?? ucfirst($status), $kinds[$status] ?? '');
}

// Change an order's status and keep product stock correct.
// Stock is taken when the order is first confirmed and given back if it is cancelled.
// Returns an error message, or null on success.
function change_order_status($orderId, $status) {
    global $pdo;
    if (!isset(ORDER_STATUSES[$status])) return 'Unknown status.';
    $pdo->beginTransaction();
    try {
        $o = row('SELECT * FROM orders WHERE id = ?', [$orderId]);
        if (!$o) { $pdo->rollBack(); return 'Order not found.'; }
        $take = $status !== 'pending' && $status !== 'cancelled';
        if ($take && !$o['stock_taken'] && $o['product_id']) {
            $stock = (int)scalar('SELECT stock FROM products WHERE id = ?', [$o['product_id']]);
            if ($stock < $o['quantity']) { $pdo->rollBack(); return "Not enough stock: only $stock left."; }
            $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?')->execute([$o['quantity'], $o['product_id']]);
            $o['stock_taken'] = 1;
        } elseif (in_array($status, ['cancelled', 'pending'], true) && $o['stock_taken'] && $o['product_id']) {
            $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')->execute([$o['quantity'], $o['product_id']]);
            $o['stock_taken'] = 0;
        }
        $pdo->prepare('UPDATE orders SET status = ?, stock_taken = ?, updated_at = ? WHERE id = ?')
            ->execute([$status, $o['stock_taken'], now(), $orderId]);
        $pdo->commit();
        return null;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        return 'Could not update the order.';
    }
}

// Unread chat messages for the current user: customers see staff replies, admins see customer messages
function unread_order_messages() {
    $u = current_user();
    if (!$u) return 0;
    if ($u['role'] === 'admin') {
        return (int)scalar('SELECT COUNT(*) FROM order_messages m JOIN orders o ON o.id = m.order_id
                            WHERE m.is_read = 0 AND m.user_id = o.user_id');
    }
    return (int)scalar('SELECT COUNT(*) FROM order_messages m JOIN orders o ON o.id = m.order_id
                        WHERE o.user_id = ? AND m.user_id <> ? AND m.is_read = 0', [$u['id'], $u['id']]);
}
