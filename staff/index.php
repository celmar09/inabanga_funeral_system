<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$pageTitle = 'Staff Accounts';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $t = q_one('SELECT * FROM staff WHERE staff_id = ? AND is_active = 0 AND last_login IS NULL', [(int)pv('staff_id')]);
    if ($t && pv('action') === 'approve') { q_run('UPDATE staff SET is_active = 1 WHERE staff_id = ?', [$t['staff_id']]); audit('staff_approve', 'staff', $t['staff_id'], $t['username'] . ' approved'); flash_set('success', $t['full_name'] . ' can now log in.'); }
    elseif ($t && pv('action') === 'reject') { q_run('UPDATE staff SET is_active = 0, last_login = NULL WHERE staff_id = ?', [$t['staff_id']]); flash_set('info', 'Left inactive. Edit the account to change anything.'); }
    redirect('staff/index.php');
}
$rows = q_all('SELECT s.*, b.branch_name FROM staff s LEFT JOIN branches b ON b.branch_id=s.branch_id ORDER BY s.is_active DESC, s.role, s.full_name');
require __DIR__ . '/../includes/header.php';
?>
<div class="actions"><a class="btn btn-primary" href="create.php">+ Create Account</a></div>
<div class="card"><div class="table-wrap"><table><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Branch</th><th>Status</th><th>Last login</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['username']) ?></td><td><?= e(ucfirst($r['role'])) ?></td><td><?= e($r['branch_name'] ?: 'All / unassigned') ?></td><td><?= $r['is_active'] ? badge('Active') : ($r['last_login'] === null ? badge('Pending') . ' <small class="muted">awaiting approval</small>' : badge('Inactive')) ?><?= $r['must_change_password'] ? ' <small class="muted">(must change password)</small>' : '' ?></td><td><?= e(fmt_dt($r['last_login'])) ?></td><td><?php if (!$r['is_active'] && $r['last_login'] === null): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="staff_id" value="<?= (int)$r['staff_id'] ?>"><input type="hidden" name="action" value="approve"><button class="btn btn-sm btn-primary" type="submit">Approve</button></form> <?php endif; ?><a href="edit.php?id=<?= (int)$r['staff_id'] ?>">Edit / reset</a></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
