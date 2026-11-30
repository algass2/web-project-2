<?php
$adminTab = $adminTab ?? 'overview';
$newMsgs = unread_order_messages();
$tabs = [
    'overview'  => ['admin.php', 'Overview'],
    'users'     => ['admin_users.php', 'Users'],
    'orders'    => ['admin_orders.php', 'Orders' . ($newMsgs ? ' <span class="nav-count">' . $newMsgs . '</span>' : '')],
    'products'  => ['admin_products.php', 'Products'],
    'events'    => ['admin_events.php', 'Events'],
    'resources' => ['admin_resources.php', 'Resources'],
    'forum'     => ['admin_forum.php', 'Forum'],
    'reports'   => ['admin_reports.php', 'Reports'],
];
?>
<div class="admin-head">
  <h1>Admin panel</h1>
  <nav class="tabs" aria-label="Admin sections">
    <?php foreach ($tabs as $key => [$href, $label]): ?>
      <a href="<?= $href ?>" class="<?= $adminTab === $key ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
</div>
<?php
// Horizontal bar chart drawn with plain HTML/CSS (no external libraries needed)
function bar_chart(array $data, $empty = 'No data yet.') {
    if (!$data) return '<p class="muted">' . e($empty) . '</p>';
    $max = max(array_values($data)) ?: 1;
    $html = '<div class="bar-chart">';
    foreach ($data as $label => $value) {
        $w = round($value / $max * 100);
        $html .= '<div class="bar-row"><span class="bar-label">' . e($label) . '</span>'
               . '<span class="bar-track"><span class="bar-fill" style="width:' . $w . '%"></span></span>'
               . '<span class="bar-value">' . (int)$value . '</span></div>';
    }
    return $html . '</div>';
}
