<?php
require_once 'includes/auth.php';
require_admin();

if (check_post()) {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete_thread') {
        $pdo->prepare('DELETE FROM forum_threads WHERE id = ?')->execute([$id]);
        set_flash('Discussion deleted.');
    } elseif ($action === 'delete_post') {
        $pdo->prepare('DELETE FROM forum_posts WHERE id = ?')->execute([$id]);
        set_flash('Reply deleted.');
    } elseif ($action === 'pin') {
        $pdo->prepare('UPDATE forum_threads SET is_pinned = 1 - is_pinned WHERE id = ?')->execute([$id]);
        set_flash('Pin updated.');
    }
    redirect('admin_forum.php');
}

$threads = rows(
    'SELECT t.*, u.full_name, (SELECT COUNT(*) FROM forum_posts p WHERE p.thread_id = t.id) AS replies
     FROM forum_threads t JOIN users u ON u.id = t.user_id ORDER BY t.created_at DESC');
$posts = rows(
    'SELECT p.*, u.full_name, t.title FROM forum_posts p JOIN users u ON u.id = p.user_id JOIN forum_threads t ON t.id = p.thread_id
     ORDER BY p.created_at DESC LIMIT 20');

$pageTitle = 'Moderate forum';
$activeNav = 'admin';
$adminTab = 'forum';
require 'includes/header.php';
require 'includes/admin_nav.php';
?>
<section class="panel">
  <h2>Discussions</h2>
  <div class="table-wrap">
  <table class="data-table">
    <thead><tr><th>Title</th><th>Author</th><th>Topic</th><th>Replies</th><th>Posted</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($threads as $t): ?>
      <tr>
        <td><?= $t['is_pinned'] ? '📌 ' : '' ?><a href="thread.php?id=<?= (int)$t['id'] ?>"><?= e($t['title']) ?></a></td>
        <td><?= e($t['full_name']) ?></td>
        <td><?= badge($t['topic']) ?></td>
        <td><?= (int)$t['replies'] ?></td>
        <td><?= e(fmt_date($t['created_at'])) ?></td>
        <td class="cell-actions">
          <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="pin"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="link-btn"><?= $t['is_pinned'] ? 'Unpin' : 'Pin' ?></button></form>
          <form method="post" class="inline-form" data-confirm="Delete this discussion and all replies?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_thread"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="link-btn danger">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>

<section class="panel">
  <h2>Latest replies</h2>
  <div class="table-wrap">
  <table class="data-table">
    <thead><tr><th>Reply</th><th>Author</th><th>In</th><th>Posted</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($posts as $p): ?>
      <tr>
        <td><?= e(mb_strimwidth($p['body'], 0, 90, '…')) ?></td>
        <td><?= e($p['full_name']) ?></td>
        <td><a href="thread.php?id=<?= (int)$p['thread_id'] ?>"><?= e(mb_strimwidth($p['title'], 0, 40, '…')) ?></a></td>
        <td><?= e(fmt_date($p['created_at'])) ?></td>
        <td><form method="post" class="inline-form" data-confirm="Delete this reply?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_post"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="link-btn danger">Delete</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
