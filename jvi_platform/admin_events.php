<?php
require_once 'includes/auth.php';
require_admin();

$me = current_user();
$errors = [];
$types = ['event', 'workshop', 'training'];
$editing = isset($_GET['edit']) ? row('SELECT * FROM events WHERE id = ?', [(int)$_GET['edit']]) : null;
$form = $editing ?: ['title' => '', 'description' => '', 'type' => 'workshop', 'topic' => TOPICS[0], 'location' => '', 'starts_at' => '', 'ends_at' => '', 'capacity' => 30];

if (check_post()) {
    $action = $_POST['action'] ?? 'save';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM events WHERE id = ?')->execute([(int)$_POST['id']]);
        set_flash('Event deleted.');
        redirect('admin_events.php');
    }

    $form = [
        'title'       => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'type'        => $_POST['type'] ?? '',
        'topic'       => $_POST['topic'] ?? '',
        'location'    => trim($_POST['location'] ?? ''),
        'starts_at'   => str_replace('T', ' ', $_POST['starts_at'] ?? ''),
        'ends_at'     => str_replace('T', ' ', $_POST['ends_at'] ?? ''),
        'capacity'    => (int)($_POST['capacity'] ?? 0),
    ];
    if ($form['title'] === '') $errors[] = 'Enter a title.';
    if ($form['description'] === '') $errors[] = 'Enter a description.';
    if (!in_array($form['type'], $types, true)) $errors[] = 'Choose a type.';
    if (!in_array($form['topic'], TOPICS, true)) $errors[] = 'Choose a topic.';
    if ($form['location'] === '') $errors[] = 'Enter a location (or "Online").';
    $s = strtotime($form['starts_at']); $en = strtotime($form['ends_at']);
    if (!$s || !$en) $errors[] = 'Enter a valid start and end date/time.';
    elseif ($en <= $s) $errors[] = 'The end must be after the start.';
    if ($form['capacity'] < 1 || $form['capacity'] > 5000) $errors[] = 'Capacity must be between 1 and 5000.';

    if (!$errors) {
        $form['starts_at'] = date('Y-m-d H:i:s', $s);
        $form['ends_at']   = date('Y-m-d H:i:s', $en);
        $vals = [$form['title'], $form['description'], $form['type'], $form['topic'], $form['location'], $form['starts_at'], $form['ends_at'], $form['capacity']];
        if ($editing) {
            $pdo->prepare('UPDATE events SET title=?, description=?, type=?, topic=?, location=?, starts_at=?, ends_at=?, capacity=? WHERE id=?')
                ->execute(array_merge($vals, [$editing['id']]));
            set_flash('Event updated.');
        } else {
            $pdo->prepare('INSERT INTO events (title, description, type, topic, location, starts_at, ends_at, capacity, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute(array_merge($vals, [$me['id'], now()]));
            set_flash('Event created and now visible to members.');
        }
        redirect('admin_events.php');
    }
}

$events = rows(
    "SELECT e.*,
       (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS booked,
       (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status = 'attended') AS attended
     FROM events e ORDER BY e.starts_at DESC");
$dt = fn($v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : '';

$pageTitle = 'Manage events';
$activeNav = 'admin';
$adminTab = 'events';
require 'includes/header.php';
require 'includes/admin_nav.php';
?>
<div class="admin-split">
  <section class="panel">
    <h2><?= $editing ? 'Edit event' : 'Add an event' ?></h2>
    <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label for="title">Title</label><input type="text" id="title" name="title" value="<?= e($form['title']) ?>" required>
      <div class="form-grid">
        <div><label for="type">Type</label><select id="type" name="type"><?php foreach ($types as $t): ?><option value="<?= $t ?>" <?= $form['type'] === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?></select></div>
        <div><label for="topic">Topic</label><select id="topic" name="topic"><?php foreach (TOPICS as $t): ?><option <?= $form['topic'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
        <div><label for="starts_at">Starts</label><input type="datetime-local" id="starts_at" name="starts_at" value="<?= e($dt($form['starts_at'])) ?>" required></div>
        <div><label for="ends_at">Ends</label><input type="datetime-local" id="ends_at" name="ends_at" value="<?= e($dt($form['ends_at'])) ?>" required></div>
        <div><label for="location">Location</label><input type="text" id="location" name="location" value="<?= e($form['location']) ?>" required></div>
        <div><label for="capacity">Capacity</label><input type="number" id="capacity" name="capacity" min="1" value="<?= (int)$form['capacity'] ?>" required></div>
      </div>
      <label for="description">Description</label><textarea id="description" name="description" rows="4" required><?= e($form['description']) ?></textarea>
      <button class="btn"><?= $editing ? 'Save changes' : 'Create event' ?></button>
      <?php if ($editing): ?><a href="admin_events.php" class="btn btn-outline">Cancel</a><?php endif; ?>
    </form>
  </section>

  <section>
    <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Event</th><th>Date</th><th>Booked</th><th>Attended</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($events as $ev): $past = strtotime($ev['starts_at']) < time(); ?>
        <tr class="<?= $past ? 'row-muted' : '' ?>">
          <td><strong><?= e($ev['title']) ?></strong><br><?= badge(ucfirst($ev['type']), 'badge-' . $ev['type']) ?> <span class="muted small"><?= e($ev['location']) ?></span></td>
          <td><?= e(fmt_date($ev['starts_at'], 'j M Y')) ?><br><span class="muted small"><?= $past ? 'Past' : 'Upcoming' ?></span></td>
          <td><?= (int)$ev['booked'] ?>/<?= (int)$ev['capacity'] ?></td>
          <td><?= (int)$ev['attended'] ?></td>
          <td class="cell-actions">
            <a href="admin_attendance.php?id=<?= (int)$ev['id'] ?>">Attendance</a>
            <a href="admin_events.php?edit=<?= (int)$ev['id'] ?>">Edit</a>
            <form method="post" class="inline-form" data-confirm="Delete this event and all its bookings?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$ev['id'] ?>"><button class="link-btn danger">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </section>
</div>
<?php require 'includes/footer.php'; ?>
