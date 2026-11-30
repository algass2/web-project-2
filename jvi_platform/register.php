<?php
require_once 'includes/auth.php';

if (is_logged_in()) redirect('dashboard.php');

$errors = [];
$old = ['full_name' => '', 'username' => '', 'email' => '', 'skill_level' => 'beginner', 'location' => '', 'interests' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your session expired. Reload the page and try again.';
    }

    $old['full_name']   = trim($_POST['full_name'] ?? '');
    $old['username']    = trim($_POST['username'] ?? '');
    $old['email']       = trim($_POST['email'] ?? '');
    $old['location']    = trim($_POST['location'] ?? '');
    $old['skill_level'] = $_POST['skill_level'] ?? 'beginner';
    $old['interests']   = array_values(array_intersect(TOPICS, (array)($_POST['interests'] ?? [])));
    $password           = $_POST['password'] ?? '';
    $confirm            = $_POST['confirm_password'] ?? '';

    // Validation
    if ($old['full_name'] === '' || mb_strlen($old['full_name']) > 100) $errors[] = 'Enter your full name.';
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $old['username'])) {
        $errors[] = 'Username must be 3–30 characters: letters, numbers or underscores.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (!in_array($old['skill_level'], LEVELS, true)) $errors[] = 'Choose your experience level.';
    if (!$old['interests']) $errors[] = 'Pick at least one topic you are interested in.';
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must be at least 8 characters and include a letter and a number.';
    }
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (empty($_POST['agree'])) $errors[] = 'Please agree to the customer code of conduct.';

    // Check that username/email are not already taken
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$old['username'], $old['email']]);
        if ($stmt->fetch()) $errors[] = 'That username or email is already registered.';
    }

    // Save the member with a hashed password
    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, username, email, password_hash, skill_level, interests, location, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $old['full_name'], $old['username'], $old['email'],
            password_hash($password, PASSWORD_DEFAULT),
            $old['skill_level'], implode(',', $old['interests']), $old['location'], now(),
        ]);
        set_flash('Welcome to ' . ORG_NAME . '! Your account is ready, log in to continue.');
        redirect('login.php');
    }
}

$pageTitle = 'Join us';
$activeNav = 'register';
require 'includes/header.php';
?>
<section class="auth-card auth-wide">
  <h1>Join <?= e(ORG_NAME) ?></h1>
  <p class="muted">Create a free account for customers, agents and technicians.</p>

  <?php if ($errors): ?>
    <div class="alert alert-error" role="alert">
      <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div>
        <label for="full_name">Full name</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required>
      </div>
      <div>
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" required>
      </div>
      <div>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
      </div>
      <div>
        <label for="location">Town / city <span class="muted">(optional)</span></label>
        <input type="text" id="location" name="location" value="<?= e($old['location']) ?>" placeholder="e.g. Freetown">
      </div>
      <div>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="8" required aria-describedby="pw-help">
        <small id="pw-help" class="muted">At least 8 characters, with a letter and a number.</small>
      </div>
      <div>
        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>
      </div>
    </div>

    <label for="skill_level">Your experience level</label>
    <select id="skill_level" name="skill_level">
      <?php foreach (LEVELS as $lvl): ?>
        <option value="<?= $lvl ?>" <?= $old['skill_level'] === $lvl ? 'selected' : '' ?>><?= ucfirst($lvl) ?></option>
      <?php endforeach; ?>
    </select>

    <fieldset class="chips">
      <legend>Which products and services interest you? <span class="muted">(we use this to personalise your dashboard)</span></legend>
      <?php foreach (TOPICS as $t): ?>
        <label class="chip"><input type="checkbox" name="interests[]" value="<?= e($t) ?>" <?= in_array($t, $old['interests'], true) ? 'checked' : '' ?>> <?= e($t) ?></label>
      <?php endforeach; ?>
    </fieldset>

    <label class="check"><input type="checkbox" name="agree" value="1"> I agree to be kind, respectful and to follow the customer code of conduct.</label>

    <button type="submit" class="btn btn-full">Create account</button>
  </form>
  <p class="switch">Already a member? <a href="login.php">Log in</a></p>
</section>
<?php require 'includes/footer.php'; ?>
