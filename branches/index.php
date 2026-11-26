<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Branches';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); require_admin();
    $st = q_one('SELECT * FROM staff WHERE staff_id = ?', [(int)pv('staff_id')]);
    $brn = pv('branch_id') === '' ? null : q_one('SELECT * FROM branches WHERE branch_id = ?', [(int)pv('branch_id')]);
    if (!$st || (pv('branch_id') !== '' && !$brn)) flash_set('error', 'Invalid staff member or branch.');
    elseif ($st['role'] === 'staff' && !$brn) flash_set('error', 'Staff accounts must belong to a branch.');
    else { q_run('UPDATE staff SET branch_id = ? WHERE staff_id = ?', [$brn['branch_id'] ?? null, $st['staff_id']]); audit('staff_branch_assign', 'staff', $st['staff_id'], $st['username'] . ' -> ' . ($brn['branch_name'] ?? 'none')); flash_set('success', 'Branch assignment updated.'); }
    redirect('branches/index.php');
}
$bf = branch_scope();
$branches = q_all('SELECT b.*, (SELECT COUNT(*) FROM funeral_cases c WHERE c.branch_id=b.branch_id) cases_total,
  (SELECT COUNT(*) FROM funeral_cases c WHERE c.branch_id=b.branch_id AND c.status IN (\'Inquiry\',\'Pending\',\'Ongoing\')) cases_open,
  (SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN funeral_cases c ON c.case_id=p.case_id WHERE c.branch_id=b.branch_id AND p.status=\'Valid\') collected,
  (SELECT COALESCE(SUM(GREATEST(v.balance,0)),0) FROM v_payment_summary v WHERE v.branch_id=b.branch_id AND v.status<>\'Cancelled\') outstanding
  FROM branches b' . ($bf ? ' WHERE b.branch_id = ?' : '') . ' ORDER BY b.branch_id', $bf ? [$bf] : []);
$staff = q_all('SELECT s.*, b.branch_name FROM staff s LEFT JOIN branches b ON b.branch_id=s.branch_id WHERE s.is_active = 1 ORDER BY b.branch_name, s.full_name');
require __DIR__ . '/../includes/header.php';
?>
<div class="grid-2"><?php foreach ($branches as $b): ?><div class="card"><h2><?= e($b['branch_name']) ?></h2><p class="muted"><?= e($b['address']) ?></p>
<dl class="dl"><dt>Total cases</dt><dd><?= (int)$b['cases_total'] ?></dd><dt>Open cases</dt><dd><?= (int)$b['cases_open'] ?></dd><dt>Collected</dt><dd><?= e(money($b['collected'])) ?></dd><dt>Outstanding</dt><dd><?= e(money($b['outstanding'])) ?></dd></dl>
<p><a href="../transactions.php?branch=<?= (int)$b['branch_id'] ?>">View cases</a> · <a href="../reports/collections.php?mode=monthly&amp;branch=<?= (int)$b['branch_id'] ?>">Branch report</a></p></div><?php endforeach; ?></div>
<div class="card"><h2>Staff by branch</h2><div class="table-wrap"><table><thead><tr><th>Name</th><th>Role</th><th>Branch</th><?php if (is_admin()): ?><th>Assign to branch</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($staff as $s): if ($bf && (int)$s['branch_id'] !== $bf) continue; ?><tr><td><?= e($s['full_name']) ?></td><td><?= e(ucfirst($s['role'])) ?></td><td><?= e($s['branch_name'] ?: 'All / unassigned') ?></td>
<?php if (is_admin()): ?><td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="staff_id" value="<?= (int)$s['staff_id'] ?>"><select name="branch_id" style="width:auto"><option value="">— None (admins) —</option><?php foreach (all_branches() as $b): ?><option value="<?= (int)$b['branch_id'] ?>" <?= (int)$s['branch_id'] === (int)$b['branch_id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select> <button class="btn btn-sm" type="submit">Save</button></form></td><?php endif; ?></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
