<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$s = ['full_name' => '', 'username' => '', 'role' => 'staff', 'branch_id' => '', 'is_active' => 1];
if ($id) { $s = q_one('SELECT * FROM staff WHERE staff_id = ?', [$id]) ?: null; if (!$s) not_found('Staff account'); }
$errors = []; $pw = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s['full_name'] = pv('full_name'); $s['role'] = pv('role'); $s['branch_id'] = pv('branch_id'); $s['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    if (!$id) $s['username'] = pv('username');
    $pw = (string)($_POST['password'] ?? '');
    if ($s['full_name'] === '' || mb_strlen($s['full_name']) > 150) $errors['full_name'] = 'Full name is required.';
    if (!$id) {
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $s['username'])) $errors['username'] = '3-50 characters: letters, numbers, dot, dash, underscore.';
        elseif (q_one('SELECT 1 FROM staff WHERE username = ?', [$s['username']])) $errors['username'] = 'Username already taken.';
    }
    if (!in_array($s['role'], ['admin', 'staff'], true)) $errors['role'] = 'Select a role.';
    if ($s['branch_id'] !== '' && !q_one('SELECT 1 FROM branches WHERE branch_id = ?', [(int)$s['branch_id']])) $errors['branch_id'] = 'Select a valid branch.';
    if ($s['role'] === 'staff' && $s['branch_id'] === '') $errors['branch_id'] = 'Staff accounts must be assigned to a branch.';
    if (!$id && strlen($pw) < 8) $errors['password'] = 'Temporary password must be at least 8 characters.';
    if ($id && $pw !== '' && strlen($pw) < 8) $errors['password'] = 'New password must be at least 8 characters.';
    if ($id && $id === (int)current_user()['staff_id'] && (!$s['is_active'] || $s['role'] !== 'admin')) $errors['role'] = 'You cannot deactivate or demote your own account.';
    if ($id && !$errors && ($s['role'] !== 'admin' || !$s['is_active']) && q_val("SELECT COUNT(*) FROM staff WHERE role='admin' AND is_active=1 AND staff_id <> ?", [$id]) == 0) $errors['role'] = 'At least one active administrator is required.';
    if (!$errors) {
        $br = $s['branch_id'] !== '' ? (int)$s['branch_id'] : null;
        if ($id) {
            q_run('UPDATE staff SET full_name=?, role=?, branch_id=?, is_active=? WHERE staff_id=?', [$s['full_name'], $s['role'], $br, $s['is_active'], $id]);
            audit('staff_update', 'staff', $id, $s['username'] . ' role=' . $s['role'] . ' active=' . $s['is_active'] . ' branch=' . ($br ?? 'none'));
            if ($pw !== '') { q_run('UPDATE staff SET password_hash=?, must_change_password=1 WHERE staff_id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]); audit('staff_password_reset', 'staff', $id, $s['username']); }
            flash_set('success', 'Account updated.' . ($pw !== '' ? ' Password reset; the user must change it at next login.' : ''));
        } else {
            q_run('INSERT INTO staff (full_name, username, password_hash, role, branch_id, is_active, must_change_password) VALUES (?,?,?,?,?,?,1)', [$s['full_name'], $s['username'], password_hash($pw, PASSWORD_DEFAULT), $s['role'], $br, $s['is_active']]);
            $nid = (int)db()->lastInsertId(); audit('staff_create', 'staff', $nid, $s['username'] . ' role=' . $s['role']);
            flash_set('success', 'Account created. The user must change the temporary password at first login.');
        }
        redirect('staff/index.php');
    }
}
$br = []; foreach (all_branches() as $b) $br[$b['branch_id']] = $b['branch_name'];
$pageTitle = $id ? 'Edit Account' : 'Create Account';
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><form method="post" data-validate novalidate autocomplete="off"><?= csrf_field() ?><div class="form-grid">
<?php field('Full name', 'full_name', $s['full_name'], ['required' => 1, 'maxlength' => 150]);
if ($id) echo '<div class="form-group"><label>Username</label><input value="' . e($s['username']) . '" disabled></div>'; else field('Username', 'username', $s['username'], ['required' => 1, 'maxlength' => 50]);
field('Role', 'role', $s['role'], ['type' => 'select', 'options' => ['staff' => 'Staff', 'admin' => 'Administrator'], 'required' => 1]);
field('Branch', 'branch_id', (string)$s['branch_id'], ['type' => 'select', 'options' => $br, 'blank' => '— All / none (admins only) —', 'help' => 'Staff only see cases and payments of their assigned branch.']);
field($id ? 'Reset password (leave blank to keep current)' : 'Temporary password', 'password', '', ['type' => 'password', 'required' => !$id, 'attrs' => 'autocomplete="new-password"', 'help' => 'Minimum 8 characters. The user must change it at next login.']); ?>
<div class="form-group"><label class="check"><input type="checkbox" name="is_active" value="1" <?= $s['is_active'] ? 'checked' : '' ?>> Account active</label></div></div>
<button class="btn btn-primary" type="submit">Save account</button> <a class="btn btn-outline" href="index.php">Cancel</a></form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
