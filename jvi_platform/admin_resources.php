<?php
require_once 'includes/auth.php';
require_admin();

$me = current_user();
$errors = [];
$types = ['tutorial', 'video', 'document', 'link'];
$editing = isset($_GET['edit']) ? row('SELECT * FROM resources WHERE id = ?', [(int)$_GET['edit']]) : null;
$form = $editing ?: ['title' => '', 'summary' => '', 'body' => '', 'type' => 'tutorial', 'topic' => TOPICS[0], 'level' => 'beginner', 'url' => ''];

if (check_post()) {
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM resources WHERE id = ?')->execute([(int)$_POST['id']]);
        set_flash('Resource deleted.');
        redirect('admin_resources.php');
    }
    $form = [
        'title'   => trim($_POST['title'] ?? ''),
        'summary' => trim($_POST['summary'] ?? ''),
        'body'    => trim($_POST['body'] ?? ''),
        'type'    => $_POST['type'] ?? '',
        'topic'   => $_POST['topic'] ?? '',
        'level'   => $_POST['level'] ?? '',
        'url'     => trim($_POST['url'] ?? ''),
    ];
    if ($form['title'] === '') $errors[] = 'Enter a title.';
    if ($form['summary'] === '' || mb_strlen($form['summary']) > 255) $errors[] = 'Enter a short summary (up to 255 characters).';
    if (!in_array($form['type'], $types, true)) $errors[] = 'Choose a format.';
    if (!in_array($form['topic'], TOPICS, true)) $errors[] = 'Choose a topic.';
    if (!in_array($form['level'], LEVELS, true)) $errors[] = 'Choose a level.';
    if ($form['url'] !== '' && !preg_match('~^https?://~i', $form['url'])) $errors[] = 'The link must start with http:// or https://';

    if (!$errors) {
        $vals = [$form['title'], $form['summary'], $form['body'], $form['type'], $form['topic'], $form['level'], $form['url'] ?: null];
        if ($editing) {
            $pdo->prepare('UPDATE resources SET title=?, summary=?, body=?, type=?, topic=?, level=?, url=? WHERE id=?')->execute(array_merge($vals, [$editing['id']]));
            set_flash('Resource updated.');
        } else {
            $pdo->prepare('INSERT INTO resources (title, summary, body, type, topic, level, url, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?)')->execute(array_merge($vals, [$me['id'], now()]));
            set_flash('Resource added to the library.');
        }
        redirect('admin_resources.php');
    }
}

$resources = rows(
    "SELECT r.*,
       (SELECT COUNT(*) FROM resource_progress p WHERE p.resource_id = r.id) AS started,
       (SELECT COUNT(*) FROM resource_progress p WHERE p.resource_id = r.id AND p.status = 'completed') AS completed
     FROM resources r ORDER BY r.topic, r.title");

$pageTitle = 'Manage resources';
$activeNav = 'admin';
$adminTab = 'resources';
require 'includes/header.php';
require 'includes/admin_nav.php';
?>
<div class="admin-split">
  <section class="panel">
    <h2><?= $editing ? 'Edit resource' : 'Add a resource' ?></h2>
    <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label for="title">Title</label><input type="text" id="title" name="title" value="<?= e($form['title']) ?>" required>
      <label for="summary">Summary</label><input type="text" id="summary" name="summary" maxlength="255" value="<?= e($form['summary']) ?>" required>
      <div class="form-grid form-grid-3">
        <div><label for="type">Format</label><select id="type" name="type"><?php foreach ($types as $t): ?><option value="<?= $t ?>" <?= $form['type'] === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?></select></div>
        <div><label for="topic">Topic</label><select id="topic" name="topic"><?php foreach (TOPICS as $t): ?><option <?= $form['topic'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
        <div><label for="level">Level</label><select id="level" name="level"><?php foreach (LEVELS as $l): ?><option value="<?= $l ?>" <?= $form['level'] === $l ? 'selected' : '' ?>><?= ucfirst($l) ?></option><?php endforeach; ?></select></div>
      </div>
      <label for="url">Link <span class="muted">(optional)</span></label><input type="url" id="url" name="url" value="<?= e($form['url']) ?>" placeholder="https://">
      <label for="body">Instructions / notes</label><textarea id="body" name="body" rows="4"><?= e($form['body']) ?></textarea>
      <button class="btn"><?= $editing ? 'Save changes' : 'Add resource' ?></button>
      <?php if ($editing): ?><a href="admin_resources.php" class="btn btn-outline">Cancel</a><?php endif; ?>
    </form>
  </section>
  <section>
    <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Resource</th><th>Topic</th><th>Started</th><th>Completed</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($resources as $r): ?>
        <tr>
          <td><a href="resource.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a><br><span class="muted small"><?= e(ucfirst($r['type'])) ?> · <?= e($r['level']) ?></span></td>
          <td><?= badge($r['topic']) ?></td>
          <td><?= (int)$r['started'] ?></td>
          <td><?= (int)$r['completed'] ?></td>
          <td class="cell-actions">
            <a href="admin_resources.php?edit=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" class="inline-form" data-confirm="Delete this resource?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="link-btn danger">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </section>
</div>
<?php require 'includes/footer.php'; ?>
