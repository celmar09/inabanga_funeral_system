<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_SESSION['login_lock'] ?? 0) > time()) {
        $error = 'Too many failed attempts. Please wait a few minutes and try again.';
    } else {
        $username = pv('username');
        $row = q_one('SELECT * FROM staff WHERE username = ?', [$username]);
        $hash = $row['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuMZk3dY9GZ0g1m0bq6bI9o0m8Qm0J3eG';
        $ok = password_verify((string)($_POST['password'] ?? ''), $hash);
        if ($row && $ok && $row['is_active']) {
            session_regenerate_id(true);
            unset($_SESSION['login_fail'], $_SESSION['login_lock'], $_SESSION['csrf']);
            $_SESSION['user'] = ['staff_id' => (int)$row['staff_id'], 'full_name' => $row['full_name'], 'username' => $row['username'],
                'role' => $row['role'], 'branch_id' => $row['branch_id'], 'is_active' => 1, 'must_change_password' => $row['must_change_password']];
            $_SESSION['last_activity'] = time();
            q_run('UPDATE staff SET last_login = NOW() WHERE staff_id = ?', [$row['staff_id']]);
            audit('login', 'staff', $row['staff_id']);
            redirect($row['must_change_password'] ? 'staff/profile.php?force=1' : 'dashboard.php');
        }
        if ($row && $ok && !$row['is_active']) {
            $error = $row['last_login'] === null ? 'Your account is waiting for administrator approval.' : 'Your account has been deactivated. Contact an administrator.';
        } else {
        $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1;
        if ($_SESSION['login_fail'] >= 5) { $_SESSION['login_lock'] = time() + 300; $_SESSION['login_fail'] = 0; }
        audit('login_failed', 'staff', $row['staff_id'] ?? null, 'username attempted: ' . mb_substr($username, 0, 50));
        $error = 'Invalid username or password.';
        }
    }
}
$noAdmin = false;
try { $noAdmin = ((int)q_val("SELECT COUNT(*) FROM staff WHERE role='admin'")) === 0; } catch (Throwable $e) {}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — <?= e(APP_NAME) ?></title><link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"></head>
<body class="login-body">
<div class="login-card">
  <div class="login-brand"><span class="brand-mark">✝</span><h1><?= e(APP_NAME) ?></h1><p><?= e(APP_SUBTITLE) ?></p></div>
  <?php flash_render(); ?>
  <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <?php if ($noAdmin): ?><div class="alert alert-warning">No administrator exists yet. <a href="<?= e(url('register.php')) ?>"><strong>Create the first administrator account</strong></a>.</div><?php endif; ?>
  <form method="post" autocomplete="off" data-validate>
    <?= csrf_field() ?>
    <div class="form-group"><label for="username">Username</label><input id="username" name="username" required maxlength="50" autofocus></div>
    <div class="form-group"><label for="password">Password</label><input id="password" type="password" name="password" required></div>
    <button class="btn btn-primary btn-block" type="submit">Log in</button>
  </form>
  <p class="login-note"><?= $noAdmin ? '' : 'No account yet? <a href="' . e(url('register.php')) . '">Register</a> (needs administrator approval)<br>' ?>Authorized staff only.</p>
</div>
</body></html>
