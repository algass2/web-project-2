<?php
$orgName = ORG_NAME;
$pageTitle = $pageTitle ?? $orgName;
$activeNav = $activeNav ?? '';
$me = is_logged_in() ? current_user() : null;
function nav_link($href, $label, $key, $active) {
    $cls = $key === $active ? ' class="active" aria-current="page"' : '';
    return '<a href="' . $href . '"' . $cls . '>' . e($label) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= e($orgName) ?></title>
  <link rel="icon" href="assets/logo.png" type="image/svg+xml">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
  <a href="index.php" class="brand">
    <img src="assets/logo.png" alt="" class="logo">
    <span><?= e($orgName) ?></span>
  </a>
  <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav">Menu</button>
  <nav id="main-nav">
    <?php if ($me): ?>
      <?= nav_link('dashboard.php', 'Dashboard', 'dashboard', $activeNav) ?>
      <?= nav_link('products.php', 'Products', 'products', $activeNav) ?>
      <?php if ($me['role'] !== 'admin'): $unread = unread_order_messages(); ?>
        <a href="orders.php"<?= $activeNav === 'orders' ? ' class="active" aria-current="page"' : '' ?>>My orders<?php if ($unread): ?><span class="nav-count" title="New messages"><?= $unread ?></span><?php endif; ?></a>
      <?php endif; ?>
      <?= nav_link('events.php', 'Events', 'events', $activeNav) ?>
      <?= nav_link('resources.php', 'Resources', 'resources', $activeNav) ?>
      <?= nav_link('forum.php', 'Community', 'forum', $activeNav) ?>
      <?= nav_link('mentorship.php', 'Mentorship', 'mentorship', $activeNav) ?>
      <?= nav_link('members.php', 'Members', 'members', $activeNav) ?>
      <?php if ($me['role'] === 'admin'): ?>
        <?php $unread = unread_order_messages(); ?>
        <a href="admin.php"<?= $activeNav === 'admin' ? ' class="active" aria-current="page"' : '' ?>>Admin<?php if ($unread): ?><span class="nav-count" title="New order messages"><?= $unread ?></span><?php endif; ?></a>
      <?php endif; ?>
      <a href="profile.php" class="nav-me" title="My profile"><?= avatar_html($me, 'sm') ?><span class="sr-only">My profile</span></a>
      <a href="logout.php" class="btn btn-outline btn-sm">Log out</a>
    <?php else: ?>
      <?= nav_link('products.php', 'Products', 'products', $activeNav) ?>
      <?= nav_link('index.php#about', 'About', 'about', $activeNav) ?>
      <?= nav_link('login.php', 'Log in', 'login', $activeNav) ?>
      <a href="register.php" class="btn btn-sm">Join us</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php if ($f = flash()): ?>
  <div class="alert alert-<?= $f['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= e($f['msg']) ?></div>
<?php endif; ?>
