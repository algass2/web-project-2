<?php
require_once 'includes/auth.php';
require_login();

$q     = trim($_GET['q'] ?? '');
$topic = $_GET['topic'] ?? '';
$role  = $_GET['role'] ?? '';

$where = ['is_active = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(full_name LIKE ? OR username LIKE ? OR location LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if (in_array($topic, TOPICS, true)) {
    $where[] = 'interests LIKE ?';
    $params[] = "%$topic%";
}
if (in_array($role, ['member', 'mentor', 'admin'], true)) {
    $where[] = 'role = ?';
    $params[] = $role;
}
$members = rows('SELECT * FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY full_name', $params);

$pageTitle = 'Members';
$activeNav = 'members';
require 'includes/header.php';
?>
<div class="section-head"><h1>Members</h1><span class="muted"><?= count($members) ?> found</span></div>

<form class="filters" method="get">
  <label class="sr-only" for="q">Search</label>
  <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Search by name, username or town">
  <select name="topic" aria-label="Interest">
    <option value="">All interests</option>
    <?php foreach (TOPICS as $t): ?><option <?= $topic === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select>
  <select name="role" aria-label="Role">
    <option value="">Everyone</option>
    <option value="mentor" <?= $role === 'mentor' ? 'selected' : '' ?>>Mentors</option>
    <option value="member" <?= $role === 'member' ? 'selected' : '' ?>>Members</option>
  </select>
  <button class="btn">Filter</button>
</form>

<div class="member-grid">
  <?php foreach ($members as $m): ?>
    <a class="member-card" href="profile.php?id=<?= (int)$m['id'] ?>">
      <?= avatar_html($m, 'lg') ?>
      <strong><?= e($m['full_name']) ?></strong>
      <span class="muted small"><?= e($m['location'] ?: 'Sierra Leone') ?></span>
      <span><?= badge(ucfirst($m['role']), 'badge-role-' . $m['role']) ?> <?= badge(ucfirst($m['skill_level']), 'badge-level') ?></span>
    </a>
  <?php endforeach; ?>
</div>
<?php if (!$members): ?><p class="muted">No members match your search.</p><?php endif; ?>
<?php require 'includes/footer.php'; ?>
