<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$id = (int)($_GET['id'] ?? $me['id']);
$user = row('SELECT * FROM users WHERE id = ?', [$id]);
if (!$user || (!$user['is_active'] && !is_admin())) {
    set_flash('That member could not be found.', 'error');
    redirect('members.php');
}
$isMe = $user['id'] == $me['id'];

$attended = rows(
    "SELECT e.id, e.title, e.starts_at FROM events e JOIN event_registrations r ON r.event_id = e.id
     WHERE r.user_id = ? AND r.status = 'attended' ORDER BY e.starts_at DESC", [$id]);
$completed = rows(
    "SELECT r.id, r.title, r.topic FROM resources r JOIN resource_progress p ON p.resource_id = r.id
     WHERE p.user_id = ? AND p.status = 'completed' ORDER BY p.updated_at DESC", [$id]);
$threads = rows('SELECT id, title, created_at FROM forum_threads WHERE user_id = ? ORDER BY created_at DESC LIMIT 5', [$id]);
$postCount = (int)scalar('SELECT COUNT(*) FROM forum_posts WHERE user_id = ?', [$id]);

// Is there already a mentorship between us?
$link = row(
    "SELECT * FROM mentorships WHERE mentor_id = ? AND mentee_id = ? AND status IN ('pending','accepted')",
    [$user['id'], $me['id']]);

$pageTitle = $user['full_name'];
$activeNav = $isMe ? '' : 'members';
require 'includes/header.php';
?>
<section class="profile-head">
  <?= avatar_html($user, 'xl') ?>
  <div class="profile-info">
    <h1><?= e($user['full_name']) ?></h1>
    <p class="muted">@<?= e($user['username']) ?><?= $user['location'] ? ' &middot; ' . e($user['location']) : '' ?> &middot; Member since <?= e(fmt_date($user['created_at'], 'F Y')) ?></p>
    <p><?= badge(ucfirst($user['role']), 'badge-role-' . $user['role']) ?> <?= badge(ucfirst($user['skill_level']), 'badge-level') ?>
       <?php if (!$user['is_active']) echo badge('Deactivated', 'badge-declined'); ?></p>
    <p class="bio"><?= $user['bio'] ? nl2br(e($user['bio'])) : '<span class="muted">No bio yet.</span>' ?></p>
    <p class="tags"><?php foreach (interests_of($user) as $t) echo badge($t); ?></p>
    <div class="hero-actions left">
      <?php if ($isMe): ?>
        <a href="profile_edit.php" class="btn">Edit profile</a>
      <?php elseif ($user['role'] === 'mentor' && $me['role'] !== 'mentor'): ?>
        <?php if ($link): ?>
          <span class="badge badge-<?= e($link['status']) ?>">Mentorship <?= e($link['status']) ?></span>
        <?php else: ?>
          <a href="mentorship.php?mentor=<?= (int)$user['id'] ?>#request" class="btn">Ask to be mentored</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="stat-row">
  <div class="stat"><strong><?= count($attended) ?></strong><span>events attended</span></div>
  <div class="stat"><strong><?= count($completed) ?></strong><span>resources completed</span></div>
  <div class="stat"><strong><?= count($threads) + $postCount ?></strong><span>forum contributions</span></div>
</section>

<div class="panels">
  <section class="panel">
    <h2>Events attended</h2>
    <?php if (!$attended): ?><p class="muted">None yet.</p><?php endif; ?>
    <ul class="plain"><?php foreach ($attended as $a): ?><li><a href="event.php?id=<?= (int)$a['id'] ?>"><?= e($a['title']) ?></a> <span class="muted small"><?= e(fmt_date($a['starts_at'])) ?></span></li><?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2>Completed learning</h2>
    <?php if (!$completed): ?><p class="muted">None yet.</p><?php endif; ?>
    <ul class="plain"><?php foreach ($completed as $c): ?><li>✔ <a href="resource.php?id=<?= (int)$c['id'] ?>"><?= e($c['title']) ?></a></li><?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2>Recent discussions</h2>
    <?php if (!$threads): ?><p class="muted">No threads started.</p><?php endif; ?>
    <ul class="plain"><?php foreach ($threads as $t): ?><li><a href="thread.php?id=<?= (int)$t['id'] ?>"><?= e($t['title']) ?></a></li><?php endforeach; ?></ul>
  </section>
</div>
<?php require 'includes/footer.php'; ?>
