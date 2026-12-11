<?php
/**
 * Database connection (PDO).
 * Change these values only if your XAMPP MySQL setup is different.
 */
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'Medlink');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: empty password

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<h2 style="font-family:sans-serif">Database connection failed</h2>'
               . '<p style="font-family:sans-serif">Start MySQL in the XAMPP Control Panel, make sure the '
               . '<b>' . htmlspecialchars(DB_NAME) . '</b> database exists, and check <code>config/db.php</code>.</p>');
        }
    }
    return $pdo;
}
