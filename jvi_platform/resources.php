<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$q     = trim($_GET['q'] ?? '');
$topic = $_GET['topic'] ?? '';
$level = $_GET['level'] ?? '';
$type  = $_GET['type'] ?? '';

$where = ['1 = 1'];
$params = [$me['id']];
if ($q !== '') { $where[] = '(r.title LIKE ? OR r.summary LIKE ?)'; array_push($params, "%$q%", "%$q%"); }
if (in_array($topic, TOPICS, true)) { $where[] = 'r.topic = ?'; $params[] = $topic; }
if (in_array($level, LEVELS, true)) { $where[] = 'r.level = ?'; $params[] = $level; }
if (in_array($type, ['tutorial', 'video', 'document', 'link'], true)) { $where[] = 'r.type = ?'; $params[] = $type; }

$resources = rows(
    'SELECT r.*, p.status AS my_status FROM resources r
     LEFT JOIN resource_progress p ON p.resource_id = r.id AND p.user_id = ?
     WHERE ' . implode(' AND ', $where) . ' ORDER BY r.topic, r.level, r.title', $params);

$icons = ['tutorial' => '📘', 'video' => '🎬', 'document' => '📄', 'link' => '🔗'];
$pageTitle = 'Resources';
$activeNav = 'resources';
require 'includes/header.php';
?>
<div class="section-head"><h1>Product &amp; training library</h1><span class="muted"><?= count($resources) ?> resources</span></div>
<p class="muted">Product manuals, videos and guides chosen by our trainers. Mark them as started or completed to track your training progress.</p>

<form class="filters" method="get">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search resources" aria-label="Search resources">
  <select name="topic" aria-label="Topic"><option value="">All topics</option>
    <?php foreach (TOPICS as $t): ?><option <?= $topic === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
  <select name="level" aria-label="Level"><option value="">All levels</option>
    <?php foreach (LEVELS as $l): ?><option value="<?= $l ?>" <?= $level === $l ? 'selected' : '' ?>><?= ucfirst($l) ?></option><?php endforeach; ?></select>
  <select name="type" aria-label="Type"><option value="">All formats</option>
    <?php foreach ($icons as $t => $i): ?><option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?></select>
  <button class="btn">Filter</button>
</form>

<div class="cards cards-3">
  <?php foreach ($resources as $r): ?>
    <article class="card res-card">
      <div class="res-icon" aria-hidden="true"><?= $icons[$r['type']] ?? '📘' ?></div>
      <div>
        <p><?= badge($r['topic']) ?> <?= badge(ucfirst($r['level']), 'badge-level') ?>
          <?php if ($r['my_status'] === 'completed') echo badge('Completed', 'badge-attended');
                elseif ($r['my_status']) echo badge('In progress', 'badge-progress'); ?></p>
        <h2><a href="resource.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a></h2>
        <p class="muted"><?= e($r['summary']) ?></p>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php if (!$resources): ?><p class="muted">Nothing matches those filters.</p><?php endif; ?>
<?php require 'includes/footer.php'; ?>
