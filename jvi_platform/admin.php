<?php
require_once 'includes/auth.php';
require_admin();

$since30 = date('Y-m-d H:i:s', strtotime('-30 days'));
$kpi = [
    'Members'               => scalar('SELECT COUNT(*) FROM users WHERE is_active = 1'),
    'New in last 30 days'   => scalar('SELECT COUNT(*) FROM users WHERE created_at >= ?', [$since30]),
    'Active in last 30 days'=> scalar('SELECT COUNT(DISTINCT user_id) FROM login_log WHERE logged_in_at >= ?', [$since30]),
    'Upcoming events'       => scalar('SELECT COUNT(*) FROM events WHERE starts_at >= ?', [now()]),
    'Event bookings'        => scalar("SELECT COUNT(*) FROM event_registrations WHERE status <> 'cancelled'"),
    'Lessons completed'     => scalar("SELECT COUNT(*) FROM resource_progress WHERE status = 'completed'"),
    'Forum posts'           => scalar('SELECT (SELECT COUNT(*) FROM forum_threads) + (SELECT COUNT(*) FROM forum_posts)'),
    'Active mentorships'    => scalar("SELECT COUNT(*) FROM mentorships WHERE status = 'accepted'"),
    'Orders waiting'        => scalar("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
    'Products'              => scalar('SELECT COUNT(*) FROM products'),
    'Low / out of stock'    => scalar('SELECT COUNT(*) FROM products WHERE stock <= 5'),
];

// Charts
$signups = array_column(rows("SELECT SUBSTR(created_at, 1, 7) AS m, COUNT(*) AS n FROM users GROUP BY SUBSTR(created_at, 1, 7) ORDER BY m"), 'n', 'm');
$logins  = array_column(rows("SELECT SUBSTR(logged_in_at, 1, 7) AS m, COUNT(*) AS n FROM login_log GROUP BY SUBSTR(logged_in_at, 1, 7) ORDER BY m"), 'n', 'm');
$byTopic = array_column(rows("SELECT r.topic, COUNT(*) AS n FROM resource_progress p JOIN resources r ON r.id = p.resource_id WHERE p.status = 'completed' GROUP BY r.topic ORDER BY n DESC"), 'n', 'topic');
$interestCounts = [];
foreach (rows('SELECT interests FROM users WHERE is_active = 1') as $u) {
    foreach (interests_of($u) as $t) $interestCounts[$t] = ($interestCounts[$t] ?? 0) + 1;
}
arsort($interestCounts);
$monthLabel = fn($arr) => array_combine(array_map(fn($k) => date('M Y', strtotime($k . '-01')), array_keys($arr)), array_values($arr));

$newest = rows('SELECT * FROM users ORDER BY created_at DESC LIMIT 5');
$nextEvents = rows(
    "SELECT e.*, (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS booked
     FROM events e WHERE e.starts_at >= ? ORDER BY e.starts_at LIMIT 5", [now()]);

$pageTitle = 'Admin overview';
$activeNav = 'admin';
$adminTab = 'overview';
require 'includes/header.php';
require 'includes/admin_nav.php';
?>
<section class="kpi-grid">
  <?php foreach ($kpi as $label => $val): ?>
    <div class="stat"><strong><?= (int)$val ?></strong><span><?= e($label) ?></span></div>
  <?php endforeach; ?>
</section>

<div class="panels panels-2">
  <section class="panel"><h2>New members per month</h2><?= bar_chart($monthLabel($signups)) ?></section>
  <section class="panel"><h2>Logins per month</h2><?= bar_chart($monthLabel($logins)) ?></section>
  <section class="panel"><h2>Most popular interests</h2><?= bar_chart($interestCounts) ?></section>
  <section class="panel"><h2>Lessons completed by topic</h2><?= bar_chart($byTopic) ?></section>
</div>

<div class="panels panels-2">
  <section class="panel">
    <div class="section-head"><h2>Newest members</h2><a href="admin_users.php">Manage</a></div>
    <ul class="list">
      <?php foreach ($newest as $u): ?>
        <li><?= avatar_html($u, 'sm') ?><div><a href="profile.php?id=<?= (int)$u['id'] ?>"><?= e($u['full_name']) ?></a><br><span class="muted small">Joined <?= e(fmt_date($u['created_at'])) ?> · <?= e($u['role']) ?></span></div></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="panel">
    <div class="section-head"><h2>Next events</h2><a href="admin_events.php">Manage</a></div>
    <ul class="list">
      <?php foreach ($nextEvents as $ev): $pc = round($ev['booked'] / max(1, $ev['capacity']) * 100); ?>
        <li><div class="grow"><a href="admin_attendance.php?id=<?= (int)$ev['id'] ?>"><?= e($ev['title']) ?></a><br>
          <span class="muted small"><?= e(fmt_date($ev['starts_at'])) ?> · <?= (int)$ev['booked'] ?>/<?= (int)$ev['capacity'] ?> booked</span>
          <div class="progress progress-thin"><span style="width: <?= $pc ?>%"></span></div></div></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
<?php require 'includes/footer.php'; ?>
