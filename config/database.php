<?php
// Centralized PDO connection. Default XAMPP: user root, blank password.
// If your MySQL root account has a password, change DB_PASS below (the only place to edit).
define('DB_HOST', getenv('IFH_DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('IFH_DB_PORT') ?: '3306');
define('DB_NAME', getenv('IFH_DB_NAME') ?: 'inabanga_funeral_db');
define('DB_USER', getenv('IFH_DB_USER') ?: 'root');
define('DB_PASS', getenv('IFH_DB_PASS') !== false ? getenv('IFH_DB_PASS') : '');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            error_log('IFH database connection failed: ' . $e->getMessage());
            die('<h2>Database connection failed</h2><p>Make sure MySQL is running in XAMPP, that you imported '
              . '<code>database/inabanga_funeral_db.sql</code>, and that the credentials in '
              . '<code>config/database.php</code> are correct.</p>');
        }
    }
    return $pdo;
}
