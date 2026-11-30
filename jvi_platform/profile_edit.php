<?php
require_once 'includes/auth.php';
require_login();

$me = current_user();
$errors = [];
$avatarDir = __DIR__ . '/uploads/avatars/';

if (check_post()) {
    $action = $_POST['action'] ?? 'profile';

    if ($action === 'profile') {
        $full  = trim($_POST['full_name'] ?? '');
        $bio   = trim($_POST['bio'] ?? '');
        $loc   = trim($_POST['location'] ?? '');
        $level = $_POST['skill_level'] ?? '';
        $ints  = array_values(array_intersect(TOPICS, (array)($_POST['interests'] ?? [])));

        if ($full === '' || mb_strlen($full) > 100) $errors[] = 'Enter your full name.';
        if (mb_strlen($bio) > 1000) $errors[] = 'Keep your bio under 1000 characters.';
        if (!in_array($level, LEVELS, true)) $errors[] = 'Choose a valid level.';
        if (!$ints) $errors[] = 'Pick at least one interest.';

        // Optional profile picture upload
        $newAvatar = null;
        if (!empty($_FILES['avatar']['name'])) {
            $f = $_FILES['avatar'];
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
            if ($f['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'The picture could not be uploaded. Try a smaller file.';
            } elseif ($f['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Profile pictures must be 2 MB or smaller.';
            } else {
                // Check the real file type, not just the extension
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                if (!isset($allowed[$mime]) || !@getimagesize($f['tmp_name'])) {
                    $errors[] = 'Upload a JPG, PNG, GIF or WEBP image.';
                } else {
                    $newAvatar = 'u' . $me['id'] . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                }
            }
        }

        if (!$errors) {
            if ($newAvatar) {
                if (!is_dir($avatarDir)) mkdir($avatarDir, 0775, true);
                if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $avatarDir . $newAvatar)) {
                    $errors[] = 'Could not save the picture on the server.';
                    $newAvatar = null;
                } elseif ($me['avatar'] && is_file($avatarDir . $me['avatar'])) {
                    unlink($avatarDir . $me['avatar']); // remove the old picture
                }
            }
            if (!$errors) {
                $pdo->prepare('UPDATE users SET full_name = ?, bio = ?, location = ?, skill_level = ?, interests = ?, avatar = ? WHERE id = ?')
                    ->execute([$full, $bio, $loc, $level, implode(',', $ints), $newAvatar ?? $me['avatar'], $me['id']]);
                set_flash('Profile updated.');
                redirect('profile.php');
            }
        }
    }

    if ($action === 'remove_avatar') {
        if ($me['avatar'] && is_file($avatarDir . $me['avatar'])) unlink($avatarDir . $me['avatar']);
        $pdo->prepare('UPDATE users SET avatar = NULL WHERE id = ?')->execute([$me['id']]);
        set_flash('Profile picture removed.');
        redirect('profile_edit.php');
    }

    if ($action === 'password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($cur, $me['password_hash'])) $errors[] = 'Your current password is incorrect.';
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $errors[] = 'New password must be at least 8 characters with a letter and a number.';
        if ($new !== ($_POST['confirm_password'] ?? '')) $errors[] = 'New passwords do not match.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            set_flash('Password changed.');
            redirect('profile.php');
        }
    }
}

$myInts = interests_of($me);
$pageTitle = 'Edit profile';
require 'includes/header.php';
?>
<h1>Edit your profile</h1>
<?php if ($errors): ?>
  <div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="edit-grid">
  <section class="panel">
    <h2>Profile picture</h2>
    <div class="avatar-preview"><?= avatar_html($me, 'xl') ?></div>
    <?php if ($me['avatar']): ?>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="remove_avatar">
        <button class="btn btn-outline btn-sm">Remove picture</button>
      </form>
    <?php endif; ?>
    <p class="muted small">Choose a new picture in the form. JPG, PNG, GIF or WEBP, up to 2 MB.</p>
  </section>

  <section class="panel">
    <h2>About you</h2>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <label for="avatar">Upload a profile picture</label>
      <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp">

      <label for="full_name">Full name</label>
      <input type="text" id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? $me['full_name']) ?>" required>

      <label for="location">Town / city</label>
      <input type="text" id="location" name="location" value="<?= e($_POST['location'] ?? $me['location']) ?>">

      <label for="bio">Bio</label>
      <textarea id="bio" name="bio" rows="4" maxlength="1000"><?= e($_POST['bio'] ?? $me['bio']) ?></textarea>

      <label for="skill_level">Experience level</label>
      <select id="skill_level" name="skill_level">
        <?php foreach (LEVELS as $lvl): ?><option value="<?= $lvl ?>" <?= $me['skill_level'] === $lvl ? 'selected' : '' ?>><?= ucfirst($lvl) ?></option><?php endforeach; ?>
      </select>

      <fieldset class="chips">
        <legend>Interests</legend>
        <?php foreach (TOPICS as $t): ?>
          <label class="chip"><input type="checkbox" name="interests[]" value="<?= e($t) ?>" <?= in_array($t, $myInts, true) ? 'checked' : '' ?>> <?= e($t) ?></label>
        <?php endforeach; ?>
      </fieldset>
      <button class="btn btn-full">Save profile</button>
    </form>
  </section>

  <section class="panel">
    <h2>Change password</h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <label for="current_password">Current password</label>
      <input type="password" id="current_password" name="current_password" required>
      <label for="new_password">New password</label>
      <input type="password" id="new_password" name="new_password" required>
      <label for="confirm_password">Confirm new password</label>
      <input type="password" id="confirm_password" name="confirm_password" required>
      <button class="btn btn-full">Change password</button>
    </form>
  </section>
</div>
<?php require 'includes/footer.php'; ?>
