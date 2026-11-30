<?php
require_once 'includes/auth.php';
require_admin();

$me = current_user();

if (check_post()) {
    $target = row('SELECT * FROM users WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
    $action = $_POST['action'] ?? '';
    if (!$target) {
        set_flash('User not found.', 'error');
    } elseif ($target['id'] == $me['id'] && $action !== 'role') {
        set_flash('You cannot deactivate or delete your own account.', 'error');
    } elseif ($action === 'role') {
        $role = $_POST['role'] ?? '';
        if ($target['id'] == $me['id'] && $role !== 'admin') {
            set_flash('You cannot remove your own admin rights.', 'error');
        } elseif (in_array($role, ['member', 'mentor', 'admin'], true)) {
            $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $target['id']]);
            set_flash($target['full_name'] . ' is now ' . $role . '.');
        }
    } elseif ($action === 'toggle') {
        $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$target['is_active'] ? 0 : 1, $target['id']]);
        set_flash($target['full_name'] . ($target['is_active'] ? ' was deactivated.' : ' was reactivated.'));
    } elseif ($action === 'delete') {
        if ($target['avatar'] && is_file(__DIR__ . '/uploads/avatars/' . $target['avatar'])) unlink(__DIR__ . '/uploads/avatars/' . $target['avatar']);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$target['id']]);
        set_flash($target['full_name'] . ' was deleted.');
    }
    redirect('admin_users.php?' . http_build_query(array_intersect_key($_GET, ['q' => 1, 'role' => 1])));
}

$q = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$where = ['1 = 1'];
$params = [];
if ($q !== '') { $where[] = '(full_name LIKE ? OR username LIKE ? OR email LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if (in_array($role, ['member', 'mentor', 'admin'], true)) { $where[] = 'role = ?'; $params[] = $role; }
if ($role === 'inactive') { $where[] = 'is_active = 0'; }

$users = rows(
    'SELECT u.*, (SELECT COUNT(*) FROM login_log l WHERE l.user_id = u.id) AS logins
     FROM users u WHERE ' . implode(' AND ', $where) . ' ORDER BY u.created_at DESC', $params);

$pageTitle = 'Manage users';
$activeNav = 'admin';
$adminTab = 'users';
require 'includes/header.php';
require 'includes/admin_nav.php';
?>
<form class="filters" method="get">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name, username or email" aria-label="Search users">
  <select name="role" aria-label="Role"><option value="">All users</option>
    <?php foreach (['member' => 'Members', 'mentor' => 'Mentors', 'admin' => 'Admins', 'inactive' => 'Deactivated'] as $k => $l): ?>
      <option value="<?= $k ?>" <?= $role === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="btn">Filter</button>
</form>

<div class="table-wrap">
<table class="data-table">
  <thead><tr><th>Member</th><th>Email</th><th>Level</th><th>Joined</th><th>Last login</th><th>Logins</th><th>Role</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr class="<?= $u['is_active'] ? '' : 'row-muted' ?>">
      <td class="cell-user"><?= avatar_html($u, 'sm') ?> <a href="profile.php?id=<?= (int)$u['id'] ?>"><?= e($u['full_name']) ?></a><?= $u['is_active'] ? '' : ' ' . badge('Inactive', 'badge-declined') ?></td>
      <td><?= e($u['email']) ?></td>
      <td><?= e(ucfirst($u['skill_level'])) ?></td>
      <td><?= e(fmt_date($u['created_at'])) ?></td>
      <td><?= $u['last_login'] ? e(fmt_date($u['last_login'])) : '<span class="muted">Never</span>' ?></td>
      <td><?= (int)$u['logins'] ?></td>
      <td>
        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="role">
          <select name="role" aria-label="Role for <?= e($u['full_name']) ?>" onchange="this.form.submit()">
            <?php foreach (['member', 'mentor', 'admin'] as $r): ?><option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?>
          </select><noscript><button class="btn btn-sm">Save</button></noscript>
        </form>
      </td>
      <td class="cell-actions">
        <?php if ($u['id'] != $me['id']): ?>
          <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="toggle">
            <button class="link-btn"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
          <form method="post" class="inline-form" data-confirm="Permanently delete <?= e($u['full_name']) ?> and all their activity?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="delete">
            <button class="link-btn danger">Delete</button></form>
        <?php else: ?><span class="muted small">You</span><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require 'includes/footer.php'; ?>
