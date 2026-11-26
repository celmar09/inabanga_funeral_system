<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('dashboard.php');
$first = ((int)q_val("SELECT COUNT(*) FROM staff WHERE role = 'admin'")) === 0;   // first run: create the administrator
$errors = []; $f = ['full_name' => '', 'username' => '', 'branch_id' => ''];
$br = []; foreach (all_branches() as $b) $br[$b['branch_id']] = $b['branch_name'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($f as $k => $_) $f[$k] = pv($k);
    $pw = (string)($_POST['password'] ?? ''); $cf = (string)($_POST['confirm_password'] ?? '');
    if (($_SESSION['reg_count'] ?? 0) >= 5) $errors['username'] = 'Too many registrations from this browser session. Try again later.';
    if ($f['full_name'] === '' || mb_strlen($f['full_name']) > 150) $errors['full_name'] = 'Full name is required.';
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $f['username'])) $errors['username'] = '3-50 characters: letters, numbers, dot, dash, underscore.';
    elseif (q_one('SELECT 1 FROM staff WHERE username = ?', [$f['username']])) $errors['username'] = 'Username already taken.';
    if (!$first && !isset($br[(int)$f['branch_id']])) $errors['branch_id'] = 'Select your branch.';
    if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $errors['password'] = 'At least 8 characters with a letter and a number.';
    if ($pw !== $cf) $errors['confirm_password'] = 'Passwords do not match.';
    if (!$errors) {
        db()->beginTransaction();
        $first = ((int)q_val("SELECT COUNT(*) FROM staff WHERE role = 'admin' FOR UPDATE")) === 0;
        q_run('INSERT INTO staff (branch_id, full_name, username, password_hash, role, is_active, must_change_password) VALUES (?,?,?,?,?,?,0)',
            [$first ? null : (int)$f['branch_id'], $f['full_name'], $f['username'], password_hash($pw, PASSWORD_DEFAULT), $first ? 'admin' : 'staff', $first ? 1 : 0]);
        $nid = (int)db()->lastInsertId();
        audit($first ? 'admin_first_setup' : 'staff_register', 'staff', $nid, $f['username'] . ($first ? ' (first administrator)' : ' (pending approval)'));
        db()->commit();
        $_SESSION['reg_count'] = ($_SESSION['reg_count'] ?? 0) + 1;
        flash_set('success', $first ? 'Administrator account created. You can now log in.' : 'Registration submitted. An administrator must approve your account before you can log in.');
        redirect('login.php');
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register — <?= e(APP_NAME) ?></title><link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"></head>
<body class="login-body"><div class="login-card">
  <div class="login-brand"><span class="brand-mark">✝</span><h1><?= e(APP_NAME) ?></h1><p><?= $first ? 'Create the first administrator account' : 'Register a staff account' ?></p></div>
  <?php if (!$first): ?><div class="alert alert-info">New accounts must be approved by an administrator before they can log in.</div><?php endif; ?>
  <form method="post" data-validate novalidate autocomplete="off"><?= csrf_field() ?>
  <?php field('Full name', 'full_name', $f['full_name'], ['required' => 1, 'maxlength' => 150]);
  field('Username', 'username', $f['username'], ['required' => 1, 'maxlength' => 50]);
  if (!$first) field('Branch', 'branch_id', $f['branch_id'], ['type' => 'select', 'options' => $br, 'blank' => '— Select branch —', 'required' => 1]);
  field('Password', 'password', '', ['type' => 'password', 'required' => 1, 'attrs' => 'autocomplete="new-password"', 'help' => 'At least 8 characters with a letter and a number.']);
  field('Confirm password', 'confirm_password', '', ['type' => 'password', 'required' => 1, 'attrs' => 'autocomplete="new-password"']); ?>
  <button class="btn btn-primary btn-block" type="submit"><?= $first ? 'Create administrator' : 'Submit registration' ?></button></form>
  <p class="login-note"><a href="<?= e(url('login.php')) ?>">Back to login</a></p>
</div></body></html>
