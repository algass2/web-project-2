<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$id = (int)($_GET['id'] ?? 0);
$thread = row('SELECT t.*, u.full_name, u.avatar, u.role FROM forum_threads t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$id]);
if (!$thread) { set_flash('Discussion not found.', 'error'); redirect('forum.php'); }

$error = '';
if (check_post()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'reply') {
        $body = trim($_POST['body'] ?? '');
        if (mb_strlen($body) < 2) {
            $error = 'Write a reply first.';
        } else {
            $pdo->prepare('INSERT INTO forum_posts (thread_id, user_id, body, created_at) VALUES (?, ?, ?, ?)')->execute([$id, $me['id'], $body, now()]);
            set_flash('Reply posted.');
            redirect('thread.php?id=' . $id . '#replies');
        }
    }
    // Authors can delete their own posts; admins can moderate everything
    if ($action === 'delete_post') {
        $post = row('SELECT * FROM forum_posts WHERE id = ? AND thread_id = ?', [(int)$_POST['post_id'], $id]);
        if ($post && ($post['user_id'] == $me['id'] || is_admin())) {
            $pdo->prepare('DELETE FROM forum_posts WHERE id = ?')->execute([$post['id']]);
            set_flash('Reply deleted.');
        }
        redirect('thread.php?id=' . $id);
    }
    if ($action === 'delete_thread' && ($thread['user_id'] == $me['id'] || is_admin())) {
        $pdo->prepare('DELETE FROM forum_threads WHERE id = ?')->execute([$id]);
        set_flash('Discussion deleted.');
        redirect('forum.php');
    }
    if ($action === 'pin' && is_admin()) {
        $pdo->prepare('UPDATE forum_threads SET is_pinned = ? WHERE id = ?')->execute([$thread['is_pinned'] ? 0 : 1, $id]);
        redirect('thread.php?id=' . $id);
    }
}

$posts = rows('SELECT p.*, u.full_name, u.avatar, u.role FROM forum_posts p JOIN users u ON u.id = p.user_id WHERE p.thread_id = ? ORDER BY p.created_at', [$id]);

$pageTitle = $thread['title'];
$activeNav = 'forum';
require 'includes/header.php';
?>
<p><a href="forum.php">← Forum</a></p>
<article class="post post-op">
  <a href="profile.php?id=<?= (int)$thread['user_id'] ?>"><?= avatar_html($thread, 'md') ?></a>
  <div class="post-body">
    <p><?= badge($thread['topic']) ?> <?= $thread['is_pinned'] ? badge('Pinned', 'badge-progress') : '' ?></p>
    <h1><?= e($thread['title']) ?></h1>
    <p class="muted small"><a href="profile.php?id=<?= (int)$thread['user_id'] ?>"><?= e($thread['full_name']) ?></a><?= $thread['role'] !== 'member' ? ' · ' . e(ucfirst($thread['role'])) : '' ?> · <?= e(fmt_date($thread['created_at'], 'j M Y, g:i a')) ?></p>
    <p><?= nl2br(e($thread['body'])) ?></p>
    <div class="post-actions">
      <?php if (is_admin()): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="pin"><button class="link-btn"><?= $thread['is_pinned'] ? 'Unpin' : 'Pin' ?></button></form>
      <?php endif; ?>
      <?php if ($thread['user_id'] == $me['id'] || is_admin()): ?>
        <form method="post" data-confirm="Delete this whole discussion and its replies?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_thread"><button class="link-btn danger">Delete discussion</button></form>
      <?php endif; ?>
    </div>
  </div>
</article>

<h2 id="replies"><?= count($posts) ?> repl<?= count($posts) === 1 ? 'y' : 'ies' ?></h2>
<?php foreach ($posts as $p): ?>
  <article class="post">
    <a href="profile.php?id=<?= (int)$p['user_id'] ?>"><?= avatar_html($p, 'md') ?></a>
    <div class="post-body">
      <p class="muted small"><a href="profile.php?id=<?= (int)$p['user_id'] ?>"><strong><?= e($p['full_name']) ?></strong></a><?= $p['role'] === 'mentor' ? ' ' . badge('Mentor', 'badge-role-mentor') : '' ?> · <?= e(fmt_date($p['created_at'], 'j M Y, g:i a')) ?></p>
      <p><?= nl2br(e($p['body'])) ?></p>
      <?php if ($p['user_id'] == $me['id'] || is_admin()): ?>
        <form method="post" data-confirm="Delete this reply?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_post"><input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>"><button class="link-btn danger">Delete</button></form>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>

<section class="panel">
  <h2>Add a reply</h2>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="reply">
    <label for="body" class="sr-only">Your reply</label>
    <textarea id="body" name="body" rows="4" required placeholder="Share an answer, a tip or encouragement"></textarea>
    <button class="btn">Post reply</button>
  </form>
</section>
<?php require 'includes/footer.php'; ?>
