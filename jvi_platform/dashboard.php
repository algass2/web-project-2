<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$uid = $me['id'];
$interests = interests_of($me) ?: TOPICS;
$in = placeholders($interests);
$firstName = explode(' ', $me['full_name'])[0];
$prev = $_SESSION['prev_login'] ?? null;

// My upcoming registered events
$stmt = $pdo->prepare(
    "SELECT e.* FROM events e JOIN event_registrations r ON r.event_id = e.id
     WHERE r.user_id = ? AND r.status = 'registered' AND e.starts_at >= ? ORDER BY e.starts_at LIMIT 4");
$stmt->execute([$uid, now()]);
$myEvents = $stmt->fetchAll();

// Recommended events: match my interests, not yet registered
$stmt = $pdo->prepare(
    "SELECT e.* FROM events e WHERE e.starts_at >= ? AND e.topic IN ($in)
     AND e.id NOT IN (SELECT event_id FROM event_registrations WHERE user_id = ? AND status <> 'cancelled')
     ORDER BY e.starts_at LIMIT 3");
$stmt->execute(array_merge([now()], $interests, [$uid]));
$recEvents = $stmt->fetchAll();

// Training progress per interest topic
$stmt = $pdo->prepare(
    "SELECT r.topic, COUNT(*) AS total,
            SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) AS done
     FROM resources r LEFT JOIN resource_progress p ON p.resource_id = r.id AND p.user_id = ?
     WHERE r.topic IN ($in) GROUP BY r.topic ORDER BY r.topic");
$stmt->execute(array_merge([$uid], $interests));
$progress = $stmt->fetchAll();
$totalRes = array_sum(array_column($progress, 'total'));
$doneRes  = array_sum(array_column($progress, 'done'));
$overall  = $totalRes ? round($doneRes / $totalRes * 100) : 0;

// Continue learning, then recommendations
$stmt = $pdo->prepare(
    "SELECT r.* FROM resources r JOIN resource_progress p ON p.resource_id = r.id
     WHERE p.user_id = ? AND p.status = 'in_progress' ORDER BY p.updated_at DESC LIMIT 3");
$stmt->execute([$uid]);
$continue = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT r.* FROM resources r WHERE r.topic IN ($in)
     AND r.id NOT IN (SELECT resource_id FROM resource_progress WHERE user_id = ?)
     ORDER BY CASE WHEN r.level = ? THEN 0 ELSE 1 END, r.created_at DESC LIMIT 4");
$stmt->execute(array_merge($interests, [$uid, $me['skill_level']]));
$recRes = $stmt->fetchAll();

// Counters
$attended = (int)scalar("SELECT COUNT(*) FROM event_registrations WHERE user_id = ? AND status = 'attended'", [$uid]);
$posts    = (int)scalar("SELECT COUNT(*) FROM forum_posts WHERE user_id = ?", [$uid]) + (int)scalar("SELECT COUNT(*) FROM forum_threads WHERE user_id = ?", [$uid]);

// Community activity
$latestThreads = $pdo->query(
    "SELECT t.id, t.title, t.topic, t.created_at, u.full_name,
            (SELECT COUNT(*) FROM forum_posts p WHERE p.thread_id = t.id) AS replies
     FROM forum_threads t JOIN users u ON u.id = t.user_id ORDER BY t.created_at DESC LIMIT 4")->fetchAll();

// Mentorship status
$stmt = $pdo->prepare(
    "SELECT m.*, mu.full_name AS mentor_name, me.full_name AS mentee_name FROM mentorships m
     JOIN users mu ON mu.id = m.mentor_id JOIN users me ON me.id = m.mentee_id
     WHERE (m.mentor_id = ? OR m.mentee_id = ?) AND m.status IN ('pending','accepted') ORDER BY m.updated_at DESC");
$stmt->execute([$uid, $uid]);
$mentorships = $stmt->fetchAll();

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require 'includes/header.php';
?>
<section class="welcome welcome-row">
  <?= avatar_html($me, 'lg') ?>
  <div>
    <h1>Hello, <?= e($firstName) ?> 👋</h1>
    <p>
      <?= e(ucfirst($me['skill_level'])) ?> &middot; <?= e(ucfirst($me['role'])) ?> &middot;
      Previous login: <?= $prev ? e(fmt_date($prev, 'j M Y, g:i a')) : 'this is your first login' ?>
    </p>
    <p class="tags">Your interests: <?php foreach (interests_of($me) as $t) echo badge($t); ?> <a href="profile_edit.php" class="small">Edit</a></p>
  </div>
</section>

<section class="stat-row" aria-label="My activity">
  <div class="stat"><strong><?= count($myEvents) ?></strong><span>upcoming events booked</span></div>
  <div class="stat"><strong><?= $attended ?></strong><span>events attended</span></div>
  <div class="stat"><strong><?= (int)$doneRes ?></strong><span>lessons completed</span></div>
  <div class="stat"><strong><?= $posts ?></strong><span>community posts</span></div>
</section>

<div class="dash-grid">
  <section class="panel">
    <div class="section-head"><h2>My training progress</h2><span class="big-number"><?= $overall ?>%</span></div>
    <div class="progress" role="progressbar" aria-valuenow="<?= $overall ?>" aria-valuemin="0" aria-valuemax="100"><span style="width: <?= $overall ?>%"></span></div>
    <p class="muted small"><?= (int)$doneRes ?> of <?= (int)$totalRes ?> resources completed in your interest areas.</p>
    <ul class="topic-progress">
      <?php foreach ($progress as $p): $pc = $p['total'] ? round($p['done'] / $p['total'] * 100) : 0; ?>
        <li>
          <span><?= e($p['topic']) ?></span>
          <div class="progress progress-thin"><span style="width: <?= $pc ?>%"></span></div>
          <span class="muted small"><?= (int)$p['done'] ?>/<?= (int)$p['total'] ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="panel">
    <div class="section-head"><h2>My upcoming events</h2><a href="events.php?filter=mine">All</a></div>
    <?php if (!$myEvents): ?>
      <p class="muted">You have not booked any upcoming events yet. <a href="events.php">Browse events</a>.</p>
    <?php endif; ?>
    <ul class="list">
      <?php foreach ($myEvents as $ev): ?>
        <li>
          <div class="date-chip small-chip"><span><?= e(fmt_date($ev['starts_at'], 'M')) ?></span><strong><?= e(fmt_date($ev['starts_at'], 'j')) ?></strong></div>
          <div><a href="event.php?id=<?= (int)$ev['id'] ?>"><?= e($ev['title']) ?></a><br><span class="muted small"><?= e(fmt_date($ev['starts_at'], 'D g:i a')) ?> &middot; <?= e($ev['location']) ?></span></div>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($recEvents): ?>
      <h3 class="sub">Recommended for you</h3>
      <ul class="list">
        <?php foreach ($recEvents as $ev): ?>
          <li><div><a href="event.php?id=<?= (int)$ev['id'] ?>"><?= e($ev['title']) ?></a> <?= badge($ev['topic']) ?><br><span class="muted small"><?= e(fmt_date($ev['starts_at'], 'j M, g:i a')) ?></span></div></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="section-head"><h2>Keep learning</h2><a href="resources.php">Library</a></div>
    <?php foreach ($continue as $r): ?>
      <a class="res-row" href="resource.php?id=<?= (int)$r['id'] ?>"><span class="badge badge-progress">In progress</span> <?= e($r['title']) ?></a>
    <?php endforeach; ?>
    <h3 class="sub">Picked for your interests</h3>
    <?php foreach ($recRes as $r): ?>
      <a class="res-row" href="resource.php?id=<?= (int)$r['id'] ?>"><?= badge($r['topic']) ?> <?= e($r['title']) ?> <span class="muted small">(<?= e($r['level']) ?>)</span></a>
    <?php endforeach; ?>
    <?php if (!$recRes && !$continue): ?><p class="muted">You have completed everything in your interest areas. 🎉 Add more interests on your profile.</p><?php endif; ?>
  </section>

  <section class="panel">
    <div class="section-head"><h2>Community</h2><a href="forum.php">Forum</a></div>
    <ul class="list">
      <?php foreach ($latestThreads as $t): ?>
        <li><div><a href="thread.php?id=<?= (int)$t['id'] ?>"><?= e($t['title']) ?></a><br><span class="muted small"><?= e($t['full_name']) ?> &middot; <?= (int)$t['replies'] ?> repl<?= $t['replies'] == 1 ? 'y' : 'ies' ?> &middot; <?= e($t['topic']) ?></span></div></li>
      <?php endforeach; ?>
    </ul>
    <h3 class="sub">Mentorship</h3>
    <?php if (!$mentorships): ?>
      <p class="muted"><?= $me['role'] === 'mentor' ? 'No mentee requests yet.' : 'You don\'t have a mentor yet.' ?> <a href="mentorship.php">Find a mentor</a></p>
    <?php endif; ?>
    <?php foreach ($mentorships as $m): $isMentor = $m['mentor_id'] == $uid; ?>
      <p><?= badge(ucfirst($m['status']), 'badge-' . $m['status']) ?>
        <?= $isMentor ? 'Mentoring ' . e($m['mentee_name']) : 'Mentor: ' . e($m['mentor_name']) ?>
        &middot; <a href="mentorship.php">Manage</a></p>
    <?php endforeach; ?>
  </section>
</div>
<?php require 'includes/footer.php'; ?>
