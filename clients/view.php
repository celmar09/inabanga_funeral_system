<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$id = (int)gv('id');
$c = q_one('SELECT * FROM clients WHERE client_id = ?', [$id]) ?: null;
if (!$c) not_found('Client');
$pageTitle = 'Client Profile';
$bf = branch_scope();
$cases = q_all('SELECT f.case_id, f.case_number, f.status, f.inquiry_date, d.full_name deceased_name, b.branch_name, v.total_cost, v.total_paid, v.balance, v.payment_status
   FROM funeral_cases f JOIN deceased_persons d ON d.deceased_id=f.deceased_id JOIN branches b ON b.branch_id=f.branch_id JOIN v_payment_summary v ON v.case_id=f.case_id
   WHERE f.client_id = ?' . ($bf ? ' AND f.branch_id = ?' : '') . ' ORDER BY f.inquiry_date DESC', $bf ? [$id, $bf] : [$id]);
$dec = q_all('SELECT * FROM deceased_persons WHERE client_id = ? ORDER BY date_of_death DESC', [$id]);
require __DIR__ . '/../includes/header.php';
?>
<div class="actions"><a class="btn" href="edit.php?id=<?= $id ?>">Edit client</a><a class="btn btn-outline" href="../deceased/create.php?client_id=<?= $id ?>">+ Add deceased record</a><a class="btn btn-primary" href="../cases/create.php?client_id=<?= $id ?>">+ New funeral case</a></div>
<div class="card"><h2><?= e($c['full_name']) ?></h2><dl class="dl">
<dt>Relationship</dt><dd><?= e($c['relationship']) ?></dd><dt>Contact number</dt><dd><?= e($c['contact_number']) ?></dd>
<dt>Address</dt><dd><?= e($c['address']) ?></dd><dt>Registered</dt><dd><?= e(fmt_dt($c['created_at'])) ?></dd></dl></div>
<div class="card"><h2>Deceased records</h2><?php if (!$dec): ?><p class="empty">No deceased records linked to this client.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Name</th><th>Date of death</th><th>Place of death</th><th></th></tr></thead><tbody>
<?php foreach ($dec as $d): ?><tr><td><?= e($d['full_name']) ?></td><td><?= e(fmt_date($d['date_of_death'])) ?></td><td><?= e($d['place_of_death'] ?: '—') ?></td><td><a href="../deceased/view.php?id=<?= (int)$d['deceased_id'] ?>">View</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<div class="card"><h2>Funeral case history</h2><?php if (!$cases): ?><p class="empty">No funeral cases yet.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Case</th><th>Deceased</th><th>Branch</th><th>Status</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th><th>Payment</th></tr></thead><tbody>
<?php foreach ($cases as $r): ?><tr><td><a href="../cases/view.php?id=<?= (int)$r['case_id'] ?>"><?= e($r['case_number']) ?></a></td><td><?= e($r['deceased_name']) ?></td><td><?= e($r['branch_name']) ?></td><td><?= badge($r['status']) ?></td><td class="num"><?= e(money($r['total_cost'])) ?></td><td class="num"><?= e(money($r['total_paid'])) ?></td><td class="num"><?= e(money($r['balance'])) ?></td><td><?= badge($r['payment_status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
