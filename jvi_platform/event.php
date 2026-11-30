<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$id = (int)($_GET['id'] ?? 0);
$ev = row('SELECT * FROM events WHERE id = ?', [$id]);
if (!$ev) { set_flash('Event not found.', 'error'); redirect('events.php'); }

$reg = row('SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ?', [$id, $me['id']]);
$booked = (int)scalar("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status <> 'cancelled'", [$id]);
$isPast = strtotime($ev['starts_at']) < time();

if (check_post()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'register' && !$isPast) {
        if ($reg && $reg['status'] !== 'cancelled') {
            set_flash('You are already registered.', 'error');
        } elseif ($booked >= $ev['capacity']) {
            set_flash('Sorry, this event is full.', 'error');
        } elseif ($reg) {
            $pdo->prepare("UPDATE event_registrations SET status = 'registered', registered_at = ? WHERE id = ?")->execute([now(), $reg['id']]);
            set_flash('You are registered. See you there!');
        } else {
            $pdo->prepare("INSERT INTO event_registrations (event_id, user_id, status, registered_at) VALUES (?, ?, 'registered', ?)")->execute([$id, $me['id'], now()]);
            set_flash('You are registered. See you there!');
        }
    }
    if ($action === 'cancel' && $reg && $reg['status'] === 'registered' && !$isPast) {
        $pdo->prepare("UPDATE event_registrations SET status = 'cancelled' WHERE id = ?")->execute([$reg['id']]);
        set_flash('Your registration was cancelled.');
    }
    redirect('event.php?id=' . $id);
}

$attendees = rows(
    "SELECT u.id, u.full_name, u.avatar, r.status FROM event_registrations r JOIN users u ON u.id = r.user_id
     WHERE r.event_id = ? AND r.status <> 'cancelled' ORDER BY r.registered_at", [$id]);
$left = max(0, $ev['capacity'] - $booked);

$pageTitle = $ev['title'];
$activeNav = 'events';
require 'includes/header.php';
?>
<p><a href="events.php">← All events</a></p>
<div class="detail-grid">
  <article class="panel">
    <p><?= badge(ucfirst($ev['type']), 'badge-' . $ev['type']) ?> <?= badge($ev['topic']) ?></p>
    <h1><?= e($ev['title']) ?></h1>
    <dl class="inline-dl">
      <dt>When</dt><dd><?= e(fmt_date($ev['starts_at'], 'l j F Y, g:i a')) ?> – <?= e(fmt_date($ev['ends_at'], date('Y-m-d', strtotime($ev['starts_at'])) === date('Y-m-d', strtotime($ev['ends_at'])) ? 'g:i a' : 'j M, g:i a')) ?></dd>
      <dt>Where</dt><dd><?= e($ev['location']) ?></dd>
      <dt>Places</dt><dd><?= $left ?> of <?= (int)$ev['capacity'] ?> left</dd>
    </dl>
    <p><?= nl2br(e($ev['description'])) ?></p>
  </article>

  <aside class="panel">
    <h2>Your place</h2>
    <?php if ($isPast): ?>
      <p><?= $reg && $reg['status'] === 'attended' ? badge('You attended', 'badge-attended') : '<span class="muted">This event has finished.</span>' ?></p>
    <?php elseif ($reg && $reg['status'] === 'registered'): ?>
      <p><?= badge('Registered', 'badge-registered') ?> on <?= e(fmt_date($reg['registered_at'])) ?></p>
      <form method="post" data-confirm="Cancel your place at this event?">
        <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
        <button class="btn btn-outline btn-full">Cancel registration</button>
      </form>
    <?php elseif ($left > 0): ?>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="register">
        <button class="btn btn-full">Register for this <?= e($ev['type']) ?></button>
      </form>
    <?php else: ?>
      <p class="muted">This event is full.</p>
    <?php endif; ?>

    <h3 class="sub">Who's going (<?= count($attendees) ?>)</h3>
    <div class="avatar-stack">
      <?php foreach ($attendees as $a): ?>
        <a href="profile.php?id=<?= (int)$a['id'] ?>" title="<?= e($a['full_name']) ?>"><?= avatar_html($a, 'sm') ?></a>
      <?php endforeach; ?>
    </div>
  </aside>
</div>
<?php require 'includes/footer.php'; ?>
