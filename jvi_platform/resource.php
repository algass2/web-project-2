<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$id = (int)($_GET['id'] ?? 0);
$r = row('SELECT * FROM resources WHERE id = ?', [$id]);
if (!$r) { set_flash('Resource not found.', 'error'); redirect('resources.php'); }

$prog = row('SELECT * FROM resource_progress WHERE user_id = ? AND resource_id = ?', [$me['id'], $id]);

if (check_post()) {
    $status = $_POST['status'] ?? '';
    if ($status === 'reset') {
        $pdo->prepare('DELETE FROM resource_progress WHERE user_id = ? AND resource_id = ?')->execute([$me['id'], $id]);
        set_flash('Progress reset.');
    } elseif (in_array($status, ['in_progress', 'completed'], true)) {
        if ($prog) {
            $pdo->prepare('UPDATE resource_progress SET status = ?, updated_at = ? WHERE id = ?')->execute([$status, now(), $prog['id']]);
        } else {
            $pdo->prepare('INSERT INTO resource_progress (user_id, resource_id, status, updated_at) VALUES (?, ?, ?, ?)')->execute([$me['id'], $id, $status, now()]);
        }
        set_flash($status === 'completed' ? 'Great work! Marked as completed.' : 'Added to your learning in progress.');
    }
    redirect('resource.php?id=' . $id);
}

$completedBy = (int)scalar("SELECT COUNT(*) FROM resource_progress WHERE resource_id = ? AND status = 'completed'", [$id]);
$related = rows('SELECT id, title, level FROM resources WHERE topic = ? AND id <> ? ORDER BY level LIMIT 4', [$r['topic'], $id]);

$pageTitle = $r['title'];
$activeNav = 'resources';
require 'includes/header.php';
?>
<p><a href="resources.php">← Library</a></p>
<div class="detail-grid">
  <article class="panel">
    <p><?= badge($r['topic']) ?> <?= badge(ucfirst($r['level']), 'badge-level') ?> <?= badge(ucfirst($r['type'])) ?></p>
    <h1><?= e($r['title']) ?></h1>
    <p class="lead"><?= e($r['summary']) ?></p>
    <?php if ($r['body']): ?><h2>How to use it</h2><p><?= nl2br(e($r['body'])) ?></p><?php endif; ?>
    <?php if ($r['url']): ?>
      <p><a class="btn" href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer">Open resource ↗</a></p>
    <?php endif; ?>
    <p class="muted small"><?= $completedBy ?> member<?= $completedBy === 1 ? '' : 's' ?> completed this.</p>
  </article>
  <aside class="panel">
    <h2>Your progress</h2>
    <p><?= !$prog ? 'Not started' : badge($prog['status'] === 'completed' ? 'Completed' : 'In progress', $prog['status'] === 'completed' ? 'badge-attended' : 'badge-progress') ?></p>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <?php if (!$prog): ?>
        <button name="status" value="in_progress" class="btn btn-outline btn-full">Start learning</button>
      <?php endif; ?>
      <?php if (!$prog || $prog['status'] !== 'completed'): ?>
        <button name="status" value="completed" class="btn btn-full">Mark as completed</button>
      <?php else: ?>
        <button name="status" value="reset" class="btn btn-outline btn-full">Reset progress</button>
      <?php endif; ?>
    </form>
    <?php if ($related): ?>
      <h3 class="sub">More on <?= e($r['topic']) ?></h3>
      <ul class="plain"><?php foreach ($related as $x): ?><li><a href="resource.php?id=<?= (int)$x['id'] ?>"><?= e($x['title']) ?></a> <span class="muted small"><?= e($x['level']) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </aside>
</div>
<?php require 'includes/footer.php'; ?>
