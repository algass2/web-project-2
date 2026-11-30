<?php
require_once 'includes/auth.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$ev = row('SELECT * FROM events WHERE id = ?', [$id]);
if (!$ev) { set_flash('Event not found.', 'error'); redirect('admin_events.php'); }

if (check_post()) {
    // Save the attendance register: ticked = attended, unticked = registered
    $present = array_map('intval', (array)($_POST['attended'] ?? []));
    foreach (rows("SELECT id, user_id FROM event_registrations WHERE event_id = ? AND status <> 'cancelled'", [$id]) as $r) {
        $pdo->prepare('UPDATE event_registrations SET status = ? WHERE id = ?')
            ->execute([in_array((int)$r['user_id'], $present, true) ? 'attended' : 'registered', $r['id']]);
    }
    set_flash('Attendance saved.');
    redirect('admin_attendance.php?id=' . $id);
}

$regs = rows(
    "SELECT r.*, u.full_name, u.email, u.avatar FROM event_registrations r JOIN users u ON u.id = r.user_id
     WHERE r.event_id = ? ORDER BY r.status = 'cancelled', u.full_name", [$id]);

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance-event-' . $id . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Name', 'Email', 'Status', 'Registered at']);
    foreach ($regs as $r) fputcsv($out, [$r['full_name'], $r['email'], $r['status'], $r['registered_at']]);
    exit;
}

$pageTitle = 'Attendance';
$activeNav = 'admin';
$adminTab = 'events';
require 'includes/header.php';
require 'includes/admin_nav.php';
?>
<div class="section-head">
  <div><h2><?= e($ev['title']) ?></h2><p class="muted"><?= e(fmt_date($ev['starts_at'], 'l j F Y, g:i a')) ?> · <?= e($ev['location']) ?></p></div>
  <a class="btn btn-outline btn-sm" href="?id=<?= $id ?>&amp;export=csv">Download CSV</a>
</div>
<form method="post" class="panel">
  <?= csrf_field() ?>
  <table class="data-table">
    <thead><tr><th>Attended</th><th>Member</th><th>Email</th><th>Status</th><th>Registered</th></tr></thead>
    <tbody>
      <?php foreach ($regs as $r): $cancelled = $r['status'] === 'cancelled'; ?>
        <tr class="<?= $cancelled ? 'row-muted' : '' ?>">
          <td><input type="checkbox" name="attended[]" value="<?= (int)$r['user_id'] ?>" aria-label="<?= e($r['full_name']) ?> attended" <?= $r['status'] === 'attended' ? 'checked' : '' ?> <?= $cancelled ? 'disabled' : '' ?>></td>
          <td class="cell-user"><?= avatar_html($r, 'sm') ?> <?= e($r['full_name']) ?></td>
          <td><?= e($r['email']) ?></td>
          <td><?= badge(ucfirst($r['status']), 'badge-' . $r['status']) ?></td>
          <td><?= e(fmt_date($r['registered_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$regs): ?><tr><td colspan="5" class="muted">No one has registered yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <?php if ($regs): ?><button class="btn">Save attendance</button><?php endif; ?>
</form>
<?php require 'includes/footer.php'; ?>
