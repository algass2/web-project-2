<?php
require_once 'includes/auth.php';

if (is_logged_in()) redirect('dashboard.php');

$error = '';
$login = '';

// Simple brute-force protection: 5 failed attempts locks the form for 5 minutes
$_SESSION['login_fails'] = $_SESSION['login_fails'] ?? 0;
$lockedUntil = $_SESSION['login_locked_until'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verify_csrf()) {
        $error = 'Your session expired. Reload the page and try again.';
    } elseif ($lockedUntil > time()) {
        $error = 'Too many failed attempts. Try again in a few minutes.';
    } elseif ($login === '' || $password === '') {
        $error = 'Enter your username or email and your password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        // password_verify compares the typed password with the stored hash
        if ($user && password_verify($password, $user['password_hash'])) {
            if (!$user['is_active']) {
                $error = 'This account has been deactivated. Contact an administrator.';
            } else {
                session_regenerate_id(true); // prevents session fixation
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['prev_login'] = $user['last_login'];
                unset($_SESSION['login_fails'], $_SESSION['login_locked_until']);

                $pdo->prepare('UPDATE users SET last_login = ? WHERE id = ?')->execute([now(), $user['id']]);
                $pdo->prepare('INSERT INTO login_log (user_id, logged_in_at) VALUES (?, ?)')->execute([$user['id'], now()]);

                redirect($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
            }
        } else {
            $_SESSION['login_fails']++;
            if ($_SESSION['login_fails'] >= 5) {
                $_SESSION['login_locked_until'] = time() + 300;
                $_SESSION['login_fails'] = 0;
            }
            $error = 'Incorrect username/email or password.';
        }
    }
}

$pageTitle = 'Log in';
$activeNav = 'login';
require 'includes/header.php';
?>
<section class="auth-card">
  <h1>Welcome back</h1>
  <p class="muted">Log in to see your events, learning progress and messages.</p>

  <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>

  <form method="post" novalidate>
    <?= csrf_field() ?>
    <label for="login">Username or email</label>
    <input type="text" id="login" name="login" value="<?= e($login) ?>" required autofocus>

    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>

    <button type="submit" class="btn btn-full">Log in</button>
  </form>
  <p class="switch">New here? <a href="register.php">Create an account</a></p>
</section>
<?php require 'includes/footer.php'; ?>
