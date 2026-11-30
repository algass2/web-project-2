<?php
require_once 'includes/auth.php';

// 1. Empty the session data
$_SESSION = [];

// 2. Delete the session cookie from the browser
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// 3. Destroy the session on the server
session_destroy();

// 4. Start a fresh session just to show the message
session_start();
set_flash('You have been logged out safely. See you soon!');
header('Location: login.php');
exit;
