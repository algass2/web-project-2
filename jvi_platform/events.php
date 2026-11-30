<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$filter = $_GET['filter'] ?? 'upcoming';
$type   = $_GET['type'] ?? '';
$topic  = $_GET['topic'] ?? '';

$where = [];
$params = [$me['id']];
if ($filter === 'past') {
    $where[] = 'e.starts_at < ?'; $params[] = now();
} elseif ($filter === 'mine') {
    $where[] = "r.status IN ('registered','attended')";
} else {
    $filter = 'upcoming';
    $where[] = 'e.starts_at >= ?'; $params[] = now();
}
if (in_array($type, ['event', 'workshop', 'training'], true)) { $where[] = 'e.type = ?'; $params[] = $type; }
if (in_array($topic, TOPICS, true)) { $where[] = 'e.topic = ?'; $params[] = $topic; }

$events = rows(
    "SELECT e.*, r.status AS my_status,
            (SELECT COUNT(*) FROM event_registrations x WHERE x.event_id = e.id AND x.status <> 'cancelled') AS booked
     FROM events e LEFT JOIN event_registrations r ON r.event_id = e.id AND r.user_id = ?
     WHERE " . implode(' AND ', $where) . '
     ORDER BY e.starts_at ' . ($filter === 'upcoming' ? 'ASC' : 'DESC'), $params);

// Participation summary
$summary = row(
    "SELECT SUM(CASE WHEN status = 'registered' THEN 1 ELSE 0 END) AS registered,
            SUM(CASE WHEN status = 'attended' THEN 1 ELSE 0 END) AS attended
     FROM event_registrations WHERE user_id = ?", [$me['id']]);

$pageTitle = 'Events & workshops';
$activeNav = 'events';
require 'includes/header.php';
?>
<div class="section-head">
  <h1>Events, workshops &amp; training</h1>
  <span class="muted">You have attended <strong><?= (int)$summary['attended'] ?></strong> and booked <strong><?= (int)$summary['registered'] ?></strong></span>
</div>

<nav class="tabs" aria-label="Event filter">
  <?php foreach (['upcoming' => 'Upcoming', 'mine' => 'My events', 'past' => 'Past'] as $k => $label): ?>
    <a href="?filter=<?= $k ?>" class="<?= $filter === $k ? 'active' : '' ?>"><?= $label ?></a>
  <?php endforeach; ?>
</nav>

<form class="filters" method="get">
  <input type="hidden" name="filter" value="<?= e($filter) ?>">
  <select name="type" aria-label="Type">
    <option value="">All types</option>
    <?php foreach (['event', 'workshop', 'training'] as $t): ?><option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
  </select>
  <select name="topic" aria-label="Topic">
    <option value="">All topics</option>
    <?php foreach (TOPICS as $t): ?><option <?= $topic === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select>
  <button class="btn">Filter</button>
</form>

<div class="event-list">
  <?php foreach ($events as $ev): $full = $ev['booked'] >= $ev['capacity']; ?>
    <article class="event-card">
      <div class="date-chip"><span><?= e(fmt_date($ev['starts_at'], 'M')) ?></span><strong><?= e(fmt_date($ev['starts_at'], 'j')) ?></strong></div>
      <div class="event-body">
        <p><?= badge(ucfirst($ev['type']), 'badge-' . $ev['type']) ?> <?= badge($ev['topic']) ?>
          <?php if ($ev['my_status']) echo badge(ucfirst($ev['my_status']), 'badge-' . $ev['my_status']); ?></p>
        <h2><a href="event.php?id=<?= (int)$ev['id'] ?>"><?= e($ev['title']) ?></a></h2>
        <p class="muted small">🕘 <?= e(fmt_date($ev['starts_at'], 'D j M Y, g:i a')) ?> &nbsp; 📍 <?= e($ev['location']) ?></p>
        <p><?= e(mb_strimwidth($ev['description'], 0, 160, '…')) ?></p>
      </div>
      <div class="event-side">
        <span class="muted small"><?= (int)$ev['booked'] ?>/<?= (int)$ev['capacity'] ?> places</span>
        <a href="event.php?id=<?= (int)$ev['id'] ?>" class="btn btn-sm <?= $ev['my_status'] || $full ? 'btn-outline' : '' ?>">
          <?= $ev['my_status'] === 'registered' ? 'View booking' : ($full ? 'Full' : 'Details') ?></a>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if (!$events): ?><p class="muted">No events match.</p><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
