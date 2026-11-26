<?php
/**
 * One-time, idempotent administrator setup.
 *   Browser:  http://localhost/inabanga-funeral-system/scripts/setup_admin.php   (localhost only)
 *   Terminal: php scripts/setup_admin.php            (create if missing)
 *             php scripts/setup_admin.php --reset    (CLI only: reset 'admin' to the default password)
 * The password is stored only as a password_hash() hash and must be changed at first login.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
const DEFAULT_ADMIN_USER = 'admin';
const DEFAULT_ADMIN_PASS = 'ChangeMe@2026';
$cli = (PHP_SAPI === 'cli');
if (!$cli && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); die('This setup script can only be run from the local computer.'); }
$out = function (string $m) use ($cli) { echo $cli ? $m . PHP_EOL : '<p>' . htmlspecialchars($m) . '</p>'; };
if (!$cli) echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Setup</title></head><body style="font-family:sans-serif;max-width:640px;margin:2rem auto">';
try {
    $pdo = db();
    $reset = $cli && in_array('--reset', $argv ?? [], true);
    $st = $pdo->prepare('SELECT staff_id FROM staff WHERE username = ?'); $st->execute([DEFAULT_ADMIN_USER]); $existing = $st->fetchColumn();
    $hash = password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT);
    if ($existing && !$reset) {
        $out('Administrator "' . DEFAULT_ADMIN_USER . '" already exists. Nothing changed.');
    } elseif ($existing && $reset) {
        $pdo->prepare('UPDATE staff SET password_hash=?, must_change_password=1, is_active=1, role=\'admin\' WHERE staff_id=?')->execute([$hash, $existing]);
        $out('Administrator password reset to the default. You must change it at next login.');
    } else {
        $pdo->prepare('INSERT INTO staff (branch_id, full_name, username, password_hash, role, is_active, must_change_password) VALUES (NULL, ?, ?, ?, \'admin\', 1, 1)')->execute(['System Administrator', DEFAULT_ADMIN_USER, $hash]);
        $out('Administrator created. Username: ' . DEFAULT_ADMIN_USER . '  Temporary password: ' . DEFAULT_ADMIN_PASS);
        $out('You will be required to change this password on first login.');
    }
    if (!$cli) echo '<p><a href="' . htmlspecialchars(BASE_URL) . '/login.php">Go to login</a></p><p><small>For safety, you may delete or rename this file after setup.</small></p></body></html>';
} catch (Throwable $e) { http_response_code(500); $out('Setup failed: ' . $e->getMessage()); }
