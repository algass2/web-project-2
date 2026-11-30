<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$uid = $me['id'];
$errors = [];

if (check_post()) {
    $action = $_POST['action'] ?? '';

    // Mentee asks a mentor for help
    if ($action === 'request') {
        $mentor = row("SELECT * FROM users WHERE id = ? AND role = 'mentor' AND is_active = 1", [(int)$_POST['mentor_id']]);
        $msg = trim($_POST['message'] ?? '');
        if (!$mentor || $mentor['id'] == $uid) $errors[] = 'Choose a mentor.';
        if (mb_strlen($msg) < 10) $errors[] = 'Tell the mentor briefly what you would like help with.';
        if (!$errors && scalar("SELECT COUNT(*) FROM mentorships WHERE mentor_id = ? AND mentee_id = ? AND status IN ('pending','accepted')", [$mentor['id'], $uid])) {
            $errors[] = 'You already have an open request with this mentor.';
        }
        if (!$errors) {
            $pdo->prepare("INSERT INTO mentorships (mentor_id, mentee_id, message, status, created_at, updated_at) VALUES (?, ?, ?, 'pending', ?, ?)")
                ->execute([$mentor['id'], $uid, $msg, now(), now()]);
            set_flash('Request sent to ' . $mentor['full_name'] . '.');
            redirect('mentorship.php');
        }
    }

    // Mentor responds, or either side ends the mentorship
    if (in_array($action, ['accept', 'decline', 'end', 'withdraw'], true)) {
        $m = row('SELECT * FROM mentorships WHERE id = ?', [(int)$_POST['id']]);
        $ok = $m && (
            (in_array($action, ['accept', 'decline'], true) && $m['mentor_id'] == $uid && $m['status'] === 'pending') ||
            ($action === 'end' && in_array($uid, [$m['mentor_id'], $m['mentee_id']]) && $m['status'] === 'accepted') ||
            ($action === 'withdraw' && $m['mentee_id'] == $uid && $m['status'] === 'pending'));
        if ($ok) {
            $new = ['accept' => 'accepted', 'decline' => 'declined', 'end' => 'ended', 'withdraw' => 'ended'][$action];
            $pdo->prepare('UPDATE mentorships SET status = ?, updated_at = ? WHERE id = ?')->execute([$new, now(), $m['id']]);
            set_flash('Mentorship ' . $new . '.');
        }
        redirect('mentorship.php');
    }

    // Experienced members can volunteer as mentors
    if ($action === 'become_mentor' && $me['role'] === 'member' && $me['skill_level'] !== 'beginner') {
        $pdo->prepare("UPDATE users SET role = 'mentor' WHERE id = ?")->execute([$uid]);
        set_flash('Thank you! You are now listed as a mentor.');
        redirect('mentorship.php');
    }
    if ($action === 'stop_mentoring' && $me['role'] === 'mentor') {
        $pdo->prepare("UPDATE users SET role = 'member' WHERE id = ?")->execute([$uid]);
        set_flash('You are no longer listed as a mentor.');
        redirect('mentorship.php');
    }
}

// Mentors, best interest match first
$myInts = interests_of($me);
$mentors = rows("SELECT * FROM users WHERE role = 'mentor' AND is_active = 1 AND id <> ? ORDER BY full_name", [$uid]);
foreach ($mentors as &$m) {
    $m['shared'] = array_values(array_intersect($myInts, interests_of($m)));
    $m['mentees'] = (int)scalar("SELECT COUNT(*) FROM mentorships WHERE mentor_id = ? AND status = 'accepted'", [$m['id']]);
}
unset($m);
usort($mentors, fn($a, $b) => count($b['shared']) <=> count($a['shared']));

$asMentee = rows("SELECT m.*, u.full_name, u.avatar FROM mentorships m JOIN users u ON u.id = m.mentor_id WHERE m.mentee_id = ? ORDER BY m.updated_at DESC", [$uid]);
$asMentor = rows("SELECT m.*, u.full_name, u.avatar, u.skill_level FROM mentorships m JOIN users u ON u.id = m.mentee_id WHERE m.mentor_id = ? ORDER BY m.status = 'pending' DESC, m.updated_at DESC", [$uid]);
$preselect = (int)($_GET['mentor'] ?? 0);

$pageTitle = 'Mentorship';
$activeNav = 'mentorship';
require 'includes/header.php';
?>
<h1>Mentorship</h1>
<p class="muted">Connect with senior electricians and experienced transfer agents who guide new staff and apprentices through their first jobs.</p>

<?php if ($me['role'] === 'mentor'): ?>
<section class="panel">
  <div class="section-head"><h2>Mentee requests</h2>
    <form method="post" data-confirm="Stop being listed as a mentor?"><?= csrf_field() ?><input type="hidden" name="action" value="stop_mentoring"><button class="link-btn">Stop mentoring</button></form>
  </div>
  <?php if (!$asMentor): ?><p class="muted">No requests yet. Members will find you in the mentor list.</p><?php endif; ?>
  <?php foreach ($asMentor as $m): ?>
    <div class="mentor-row">
      <?= avatar_html($m, 'md') ?>
      <div class="grow">
        <a href="profile.php?id=<?= (int)$m['mentee_id'] ?>"><strong><?= e($m['full_name']) ?></strong></a> <?= badge(ucfirst($m['status']), 'badge-' . $m['status']) ?>
        <p class="small">"<?= e($m['message']) ?>"</p>
      </div>
      <form method="post" class="row-actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
        <?php if ($m['status'] === 'pending'): ?>
          <button name="action" value="accept" class="btn btn-sm">Accept</button>
          <button name="action" value="decline" class="btn btn-sm btn-outline">Decline</button>
        <?php elseif ($m['status'] === 'accepted'): ?>
          <button name="action" value="end" class="btn btn-sm btn-outline">End</button>
        <?php endif; ?>
      </form>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($asMentee): ?>
<section class="panel">
  <h2>My mentors</h2>
  <?php foreach ($asMentee as $m): ?>
    <div class="mentor-row">
      <?= avatar_html($m, 'md') ?>
      <div class="grow"><a href="profile.php?id=<?= (int)$m['mentor_id'] ?>"><strong><?= e($m['full_name']) ?></strong></a> <?= badge(ucfirst($m['status']), 'badge-' . $m['status']) ?>
        <p class="muted small">Requested <?= e(fmt_date($m['created_at'])) ?></p></div>
      <form method="post" class="row-actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
        <?php if ($m['status'] === 'pending'): ?><button name="action" value="withdraw" class="btn btn-sm btn-outline">Withdraw</button>
        <?php elseif ($m['status'] === 'accepted'): ?><button name="action" value="end" class="btn btn-sm btn-outline">End</button><?php endif; ?>
      </form>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="section">
  <h2>Available mentors</h2>
  <div class="member-grid">
    <?php foreach ($mentors as $m): ?>
      <div class="member-card">
        <?= avatar_html($m, 'lg') ?>
        <a href="profile.php?id=<?= (int)$m['id'] ?>"><strong><?= e($m['full_name']) ?></strong></a>
        <span class="muted small"><?= e($m['location'] ?: 'Sierra Leone') ?> · <?= $m['mentees'] ?> mentee<?= $m['mentees'] === 1 ? '' : 's' ?></span>
        <span><?php foreach (interests_of($m) as $t) echo badge($t, in_array($t, $m['shared'], true) ? 'badge-match' : ''); ?></span>
        <?php if ($m['shared']): ?><span class="small match-note">✓ Shares <?= count($m['shared']) ?> of your interests</span><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (!$mentors): ?><p class="muted">No mentors are available right now.</p><?php endif; ?>
  </div>
</section>

<?php if ($me['role'] !== 'mentor' && $mentors): ?>
<section class="panel" id="request">
  <h2>Ask for a mentor</h2>
  <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="request">
    <label for="mentor_id">Mentor</label>
    <select id="mentor_id" name="mentor_id">
      <?php foreach ($mentors as $m): ?><option value="<?= (int)$m['id'] ?>" <?= $preselect == $m['id'] ? 'selected' : '' ?>><?= e($m['full_name']) ?> — <?= e(str_replace(',', ', ', $m['interests'])) ?></option><?php endforeach; ?>
    </select>
    <label for="message">What would you like help with?</label>
    <textarea id="message" name="message" rows="3" required placeholder="e.g. I finished the electrical safety course and want help with my first solar installation."><?= e($_POST['message'] ?? '') ?></textarea>
    <button class="btn">Send request</button>
  </form>
</section>
<?php endif; ?>

<?php if ($me['role'] === 'member' && $me['skill_level'] !== 'beginner'): ?>
<section class="panel callout">
  <h2>Become a mentor</h2>
  <p>You're at <?= e($me['skill_level']) ?> level — you could help a beginner take their first steps.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="become_mentor"><button class="btn">Volunteer as a mentor</button></form>
</section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
