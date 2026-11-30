<?php
// Database connection using PDO (prepared statements protect against SQL injection)
// Default: MySQL on XAMPP. Change these four values for your hosting account.
$host   = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'jvi_platform';
$dbuser = getenv('DB_USER') ?: 'root';   // XAMPP default
$dbpass = getenv('DB_PASS') ?: '';       // XAMPP default is empty

// Optional demo mode: set DB_DRIVER=sqlite to run without MySQL.
// The SQLite file is created automatically from database.sql.
$driver = getenv('DB_DRIVER') ?: 'mysql';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    if ($driver === 'sqlite') {
        $file  = __DIR__ . '/../data/jvi_platform.sqlite';
        $fresh = !file_exists($file);
        if (!is_dir(dirname($file))) mkdir(dirname($file), 0775, true);
        $pdo = new PDO('sqlite:' . $file, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        if ($fresh) {
            // Convert the MySQL script to SQLite syntax and run it
            $sql = file_get_contents(__DIR__ . '/../database.sql');
            $sql = preg_replace('/^(CREATE DATABASE|USE)[^;]*;/mi', '', $sql);
            $sql = preg_replace('/^\s*CHARACTER SET[^;]*;/mi', '', $sql);
            $sql = str_replace('INT AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
            $pdo->exec($sql);
        }
    } else {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, $options);
    }
} catch (PDOException $e) {
    die('Could not connect to the database. Check that MySQL is running and config/db.php is correct.');
}
