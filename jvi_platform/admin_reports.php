<?php
require_once 'includes/auth.php';
require_admin();

// Reporting period (defaults to the last 90 days)
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-90 days'));
$to   = $_GET['to'] ?? date('Y-m-d');
if (!strtotime($from)) $from = date('Y-m-d', strtotime('-90 days'));
if (!strtotime($to))   $to = date('Y-m-d');
$f = date('Y-m-d 00:00:00', strtotime($from));
$t = date('Y-m-d 23:59:59', strtotime($to));

// Member engagement: activity inside the period, weighted into one score
$members = rows(
    "SELECT u.id, u.full_name, u.email, u.role, u.skill_level, u.created_at, u.last_login,
       (SELECT COUNT(*) FROM login_log l WHERE l.user_id = u.id AND l.logged_in_at BETWEEN ? AND ?) AS logins,
       (SELECT COUNT(*) FROM event_registrations r WHERE r.user_id = u.id AND r.status <> 'cancelled' AND r.registered_at BETWEEN ? AND ?) AS booked,
       (SELECT COUNT(*) FROM event_registrations r JOIN events e ON e.id = r.event_id WHERE r.user_id = u.id AND r.status = 'attended' AND e.starts_at BETWEEN ? AND ?) AS attended,
       (SELECT COUNT(*) FROM resource_progress p WHERE p.user_id = u.id AND p.status = 'completed' AND p.updated_at BETWEEN ? AND ?) AS completed,
       (SELECT COUNT(*) FROM forum_threads x WHERE x.user_id = u.id AND x.created_at BETWEEN ? AND ?)
     + (SELECT COUNT(*) FROM forum_posts x WHERE x.user_id = u.id AND x.created_at BETWEEN ? AND ?) AS posts,
       (SELECT COUNT(*) FROM mentorships m WHERE (m.mentor_id = u.id OR m.mentee_id = u.id) AND m.status = 'accepted') AS mentoring
     FROM users u WHERE u.is_active = 1", array_merge(...array_fill(0, 6, [$f, $t])));

foreach ($members as &$m) {
    $m['score'] = $m['logins'] + 2 * $m['booked'] + 3 * $m['attended'] + 3 * $m['completed'] + 2 * $m['posts'] + 2 * $m['mentoring'];
    $m['band'] = $m['score'] >= 15 ? 'High' : ($m['score'] >= 5 ? 'Medium' : 'Low');
}
unset($m);
usort($members, fn($a, $b) => $b['score'] <=> $a['score']);

// Event participation in the period
$events = rows(
    "SELECT e.id, e.title, e.type, e.topic, e.starts_at, e.capacity,
       SUM(CASE WHEN r.status IN ('registered','attended') THEN 1 ELSE 0 END) AS booked,
       SUM(CASE WHEN r.status = 'attended' THEN 1 ELSE 0 END) AS attended,
       SUM(CASE WHEN r.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
     FROM events e LEFT JOIN event_registrations r ON r.event_id = e.id
     WHERE e.starts_at BETWEEN ? AND ? GROUP BY e.id, e.title, e.type, e.topic, e.starts_at, e.capacity ORDER BY e.starts_at", [$f, $t]);

// CSV downloads
$export = $_GET['export'] ?? '';
if ($export === 'members' || $export === 'events') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $export . '-report-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    if ($export === 'members') {
        fputcsv($out, ['Name', 'Email', 'Role', 'Level', 'Logins', 'Events booked', 'Events attended', 'Lessons completed', 'Forum posts', 'Active mentorships', 'Engagement score', 'Band']);
        foreach ($members as $m) fputcsv($out, [$m['full_name'], $m['email'], $m['role'], $m['skill_level'], $m['logins'], $m['booked'], $m['attended'], $m['completed'], $m['posts'], $m['mentoring'], $m['score'], $m['band']]);
    } else {
        fputcsv($out, ['Event', 'Type', 'Topic', 'Date', 'Capacity', 'Booked', 'Attended', 'Cancelled', 'Attendance rate %']);
        foreach ($events as $e) fputcsv($out, [$e['title'], $e['type'], $e['topic'], $e['starts_at'], $e['capacity'], (int)$e['booked'], (int)$e['attended'], (int)$e['cancelled'], $e['booked'] ? round($e['attended'] / $e['booked'] * 100) : 0]);
    }
    exit;
}

// Summary figures
$bands = array_count_values(array_column($members, 'band'));
$totBooked = array_sum(array_column($events, 'booked'));
$totAttended = array_sum(array_column($events, 'attended'));
$pastBooked = array_sum(array_map(fn($e) => strtotime($e['starts_at']) < time() ? $e['booked'] : 0, $events));
$rate = $pastBooked ? round($totAttended / $pastBooked * 100) : 0;
$activeCount = count(array_filter($members, fn($m) => $m['logins'] > 0));
$newMembers = (int)scalar('SELECT COUNT(*) FROM users WHERE created_at BETWEEN ? AND ?', [$f, $t]);

$pageTitle = 'Reports';
$activeNav = 'admin';
$adminTab = 'reports';
require 'includes/header.php';
require 'includes/admin_nav.php';
$qs = 'from=' . urlencode($from) . '&amp;to=' . urlencode($to);
?>
<form class="filters" method="get">
  <label for="from">From</label><input type="date" id="from" name="from" value="<?= e($from) ?>">
  <label for="to">To</label><input type="date" id="to" name="to" value="<?= e($to) ?>">
  <button class="btn">Update report</button>
  <button type="button" class="btn btn-outline" onclick="window.print()">Print</button>
</form>

<section class="kpi-grid">
  <div class="stat"><strong><?= $newMembers ?></strong><span>new members</span></div>
  <div class="stat"><strong><?= $activeCount ?>/<?= count($members) ?></strong><span>members who logged in</span></div>
  <div class="stat"><strong><?= (int)$totBooked ?></strong><span>event bookings</span></div>
  <div class="stat"><strong><?= $rate ?>%</strong><span>attendance rate (past events)</span></div>
  <div class="stat"><strong><?= array_sum(array_column($members, 'completed')) ?></strong><span>lessons completed</span></div>
  <div class="stat"><strong><?= array_sum(array_column($members, 'posts')) ?></strong><span>forum posts</span></div>
</section>

<div class="panels panels-2">
  <section class="panel"><h2>Engagement bands</h2>
    <?= bar_chart(['High (15+)' => $bands['High'] ?? 0, 'Medium (5–14)' => $bands['Medium'] ?? 0, 'Low (0–4)' => $bands['Low'] ?? 0]) ?>
    <p class="muted small">Score = logins + 2×bookings + 3×attended + 3×lessons completed + 2×forum posts + 2×active mentorships.</p>
  </section>
  <section class="panel"><h2>Attendance by event</h2>
    <?= bar_chart(array_column(array_map(fn($e) => ['k' => mb_strimwidth($e['title'], 0, 28, '…'), 'v' => (int)$e['attended']], array_filter($events, fn($e) => strtotime($e['starts_at']) < time())), 'v', 'k'), 'No past events in this period.') ?>
  </section>
</div>

<section class="panel">
  <div class="section-head"><h2>Member engagement</h2><a class="btn btn-outline btn-sm" href="?<?= $qs ?>&amp;export=members">Download CSV</a></div>
  <div class="table-wrap">
  <table class="data-table">
    <thead><tr><th>Member</th><th>Role</th><th>Logins</th><th>Booked</th><th>Attended</th><th>Lessons</th><th>Posts</th><th>Mentoring</th><th>Score</th></tr></thead>
    <tbody>
    <?php foreach ($members as $m): ?>
      <tr>
        <td><a href="profile.php?id=<?= (int)$m['id'] ?>"><?= e($m['full_name']) ?></a></td>
        <td><?= e(ucfirst($m['role'])) ?></td>
        <td><?= (int)$m['logins'] ?></td><td><?= (int)$m['booked'] ?></td><td><?= (int)$m['attended'] ?></td>
        <td><?= (int)$m['completed'] ?></td><td><?= (int)$m['posts'] ?></td><td><?= (int)$m['mentoring'] ?></td>
        <td><?= badge($m['score'] . ' · ' . $m['band'], 'badge-band-' . strtolower($m['band'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>

<section class="panel">
  <div class="section-head"><h2>Event participation</h2><a class="btn btn-outline btn-sm" href="?<?= $qs ?>&amp;export=events">Download CSV</a></div>
  <div class="table-wrap">
  <table class="data-table">
    <thead><tr><th>Event</th><th>Date</th><th>Capacity</th><th>Booked</th><th>Attended</th><th>Cancelled</th><th>Attendance</th></tr></thead>
    <tbody>
    <?php foreach ($events as $e): $past = strtotime($e['starts_at']) < time(); ?>
      <tr>
        <td><?= e($e['title']) ?> <?= badge(ucfirst($e['type']), 'badge-' . $e['type']) ?></td>
        <td><?= e(fmt_date($e['starts_at'])) ?></td>
        <td><?= (int)$e['capacity'] ?></td><td><?= (int)$e['booked'] ?></td><td><?= (int)$e['attended'] ?></td><td><?= (int)$e['cancelled'] ?></td>
        <td><?= $past ? ($e['booked'] ? round($e['attended'] / $e['booked'] * 100) . '%' : '–') : '<span class="muted">Upcoming</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$events): ?><tr><td colspan="7" class="muted">No events in this period.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
