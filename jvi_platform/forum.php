<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$errors = [];
$topics = array_merge(['General'], TOPICS);

if (check_post()) {
    $title = trim($_POST['title'] ?? '');
    $body  = trim($_POST['body'] ?? '');
    $topic = $_POST['topic'] ?? 'General';
    if ($title === '' || mb_strlen($title) > 150) $errors[] = 'Give your discussion a title (up to 150 characters).';
    if (mb_strlen($body) < 10) $errors[] = 'Write at least a sentence so others can help.';
    if (!in_array($topic, $topics, true)) $topic = 'General';
    if (!$errors) {
        $pdo->prepare('INSERT INTO forum_threads (user_id, title, body, topic, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$me['id'], $title, $body, $topic, now()]);
        set_flash('Discussion posted.');
        redirect('thread.php?id=' . $pdo->lastInsertId());
    }
}

$filter = $_GET['topic'] ?? '';
$q = trim($_GET['q'] ?? '');
$where = ['1 = 1'];
$params = [];
if (in_array($filter, $topics, true)) { $where[] = 't.topic = ?'; $params[] = $filter; }
if ($q !== '') { $where[] = '(t.title LIKE ? OR t.body LIKE ?)'; array_push($params, "%$q%", "%$q%"); }

$threads = rows(
    "SELECT t.*, u.full_name, u.avatar, u.role,
            (SELECT COUNT(*) FROM forum_posts p WHERE p.thread_id = t.id) AS replies,
            (SELECT MAX(p.created_at) FROM forum_posts p WHERE p.thread_id = t.id) AS last_reply
     FROM forum_threads t JOIN users u ON u.id = t.user_id
     WHERE " . implode(' AND ', $where) . ' ORDER BY t.is_pinned DESC, COALESCE(
        (SELECT MAX(p.created_at) FROM forum_posts p WHERE p.thread_id = t.id), t.created_at) DESC', $params);

$pageTitle = 'Community forum';
$activeNav = 'forum';
require 'includes/header.php';
?>
<div class="section-head"><h1>Community forum</h1><a href="#new" class="btn btn-sm">Start a discussion</a></div>
<p class="muted">Ask about products, installations and money transfers, share tips and help each other. Be respectful — everyone was new once.</p>

<form class="filters" method="get">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search discussions" aria-label="Search discussions">
  <select name="topic" aria-label="Topic"><option value="">All topics</option>
    <?php foreach ($topics as $t): ?><option <?= $filter === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
  <button class="btn">Filter</button>
</form>

<div class="thread-list">
  <?php foreach ($threads as $t): ?>
    <a class="thread-row" href="thread.php?id=<?= (int)$t['id'] ?>">
      <?= avatar_html($t, 'md') ?>
      <div class="thread-main">
        <strong><?= $t['is_pinned'] ? '📌 ' : '' ?><?= e($t['title']) ?></strong>
        <span class="muted small"><?= e($t['full_name']) ?><?= $t['role'] !== 'member' ? ' (' . e($t['role']) . ')' : '' ?> &middot; <?= e(fmt_date($t['created_at'])) ?> &middot; <?= e($t['topic']) ?></span>
      </div>
      <div class="thread-meta"><strong><?= (int)$t['replies'] ?></strong><span class="muted small">replies</span></div>
    </a>
  <?php endforeach; ?>
  <?php if (!$threads): ?><p class="muted">No discussions yet. Start the first one!</p><?php endif; ?>
</div>

<section class="panel" id="new">
  <h2>Start a discussion</h2>
  <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div><label for="title">Title</label><input type="text" id="title" name="title" maxlength="150" value="<?= e($_POST['title'] ?? (isset($_GET['ask']) ? 'Question about: ' . mb_substr($_GET['ask'], 0, 120) : '')) ?>" required></div>
      <div><label for="topic">Topic</label><select id="topic" name="topic"><?php $pick = $_POST['topic'] ?? ($_GET['topic'] ?? ''); foreach ($topics as $t): ?><option <?= $pick === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
    </div>
    <label for="body">Message</label>
    <textarea id="body" name="body" rows="5" required><?= e($_POST['body'] ?? '') ?></textarea>
    <button class="btn">Post discussion</button>
  </form>
</section>
<?php require 'includes/footer.php'; ?>
