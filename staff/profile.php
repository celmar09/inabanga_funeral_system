<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(true);
$u = current_user();
$force = (bool)$u['must_change_password'];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $cur = (string)($_POST['current_password'] ?? ''); $new = (string)($_POST['new_password'] ?? ''); $conf = (string)($_POST['confirm_password'] ?? '');
    $hash = q_val('SELECT password_hash FROM staff WHERE staff_id = ?', [$u['staff_id']]);
    if (!password_verify($cur, $hash)) $errors['current_password'] = 'Current password is incorrect.';
    if (strlen($new) < 8) $errors['new_password'] = 'New password must be at least 8 characters.';
    elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $errors['new_password'] = 'Use at least one letter and one number.';
    elseif ($new === $cur) $errors['new_password'] = 'New password must be different from the current one.';
    if ($new !== $conf) $errors['confirm_password'] = 'Passwords do not match.';
    if (!$errors) {
        q_run('UPDATE staff SET password_hash = ?, must_change_password = 0 WHERE staff_id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['staff_id']]);
        audit('password_change', 'staff', $u['staff_id'], 'own password changed');
        session_regenerate_id(true);
        flash_set('success', 'Password changed successfully.');
        redirect('dashboard.php');
    }
}
$row = q_one('SELECT s.*, b.branch_name FROM staff s LEFT JOIN branches b ON b.branch_id=s.branch_id WHERE s.staff_id = ?', [$u['staff_id']]);
$pageTitle = 'My Profile';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($force): ?><div class="alert alert-warning">For security you must change your password before using the system.</div><?php endif; ?>
<div class="grid-2"><div class="card"><h2>Account</h2><dl class="dl"><dt>Name</dt><dd><?= e($row['full_name']) ?></dd><dt>Username</dt><dd><?= e($row['username']) ?></dd><dt>Role</dt><dd><?= e(ucfirst($row['role'])) ?></dd><dt>Branch</dt><dd><?= e($row['branch_name'] ?: 'All branches') ?></dd><dt>Last login</dt><dd><?= e(fmt_dt($row['last_login'])) ?></dd></dl></div>
<div class="card"><h2>Change password</h2><form method="post" data-validate novalidate><?= csrf_field() ?>
<?php field('Current password', 'current_password', '', ['type' => 'password', 'required' => 1, 'attrs' => 'autocomplete="current-password"']);
field('New password', 'new_password', '', ['type' => 'password', 'required' => 1, 'attrs' => 'autocomplete="new-password"', 'help' => 'At least 8 characters with a letter and a number.']);
field('Confirm new password', 'confirm_password', '', ['type' => 'password', 'required' => 1, 'attrs' => 'autocomplete="new-password"']); ?>
<button class="btn btn-primary" type="submit">Change password</button></form></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
