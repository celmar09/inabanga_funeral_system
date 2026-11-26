<?php
// Shared list used by cases/index.php (title "Funeral Cases") and transactions.php (title "Transaction History").
$q = gv('q'); $status = gv('status'); $pay = gv('pay'); $from = gv('from'); $to = gv('to'); $bf = effective_branch();
$where = '1=1'; $params = [];
if ($q !== '') { $where .= ' AND (c.case_number LIKE ? OR cl.full_name LIKE ? OR d.full_name LIKE ? OR b.branch_name LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%", "%$q%"); }
if ($bf) { $where .= ' AND c.branch_id = ?'; $params[] = $bf; }
if (in_array($status, CASE_STATUSES, true)) { $where .= ' AND c.status = ?'; $params[] = $status; }
if (in_array($pay, PAY_STATUSES, true)) { $where .= ' AND v.payment_status = ?'; $params[] = $pay; }
if (valid_date($from)) { $where .= ' AND c.inquiry_date >= ?'; $params[] = $from; }
if (valid_date($to)) { $where .= ' AND c.inquiry_date <= ?'; $params[] = $to; }
$from_sql = 'FROM funeral_cases c JOIN branches b ON b.branch_id=c.branch_id JOIN clients cl ON cl.client_id=c.client_id JOIN deceased_persons d ON d.deceased_id=c.deceased_id JOIN v_payment_summary v ON v.case_id=c.case_id';
$p = paginate("SELECT COUNT(*) $from_sql WHERE $where",
  "SELECT c.case_id,c.case_number,c.inquiry_date,c.status,c.updated_at,b.branch_name,cl.full_name client_name,d.full_name deceased_name,v.total_cost,v.total_paid,v.balance,v.payment_status $from_sql WHERE $where ORDER BY c.updated_at DESC, c.case_id DESC", $params);
require __DIR__ . '/header.php';
?>
<div class="actions"><a class="btn btn-primary" href="<?= e(url('cases/create.php')) ?>">+ New Funeral Case</a></div>
<form class="filters" method="get">
  <div class="fg"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Case no., client, deceased, branch"></div>
  <?php if (branch_scope() === null): ?><div class="fg"><label for="branch">Branch</label><select id="branch" name="branch"><option value="0">All</option><?php foreach (all_branches() as $b): ?><option value="<?= (int)$b['branch_id'] ?>" <?= $bf == $b['branch_id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
  <div class="fg"><label for="status">Arrangement status</label><select id="status" name="status"><option value="">All</option><?php foreach (CASE_STATUSES as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
  <div class="fg"><label for="pay">Payment status</label><select id="pay" name="pay"><option value="">All</option><?php foreach (PAY_STATUSES as $s): ?><option <?= $pay === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
  <div class="fg"><label for="from">Inquiry from</label><input type="date" id="from" name="from" value="<?= e($from) ?>"></div>
  <div class="fg"><label for="to">Inquiry to</label><input type="date" id="to" name="to" value="<?= e($to) ?>"></div>
  <button class="btn">Filter</button><a class="btn btn-outline" href="?">Clear</a>
</form>
<div class="card"><?php if (!$p['rows']): ?><p class="empty">No funeral cases match your filters.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Case no.</th><th>Client</th><th>Deceased</th><th>Branch</th><th class="num">Agreed total</th><th class="num">Paid</th><th class="num">Balance</th><th>Payment</th><th>Status</th><th>Inquiry</th><th>Last update</th></tr></thead><tbody>
<?php foreach ($p['rows'] as $r): ?><tr><td><a href="<?= e(url('cases/view.php?id=' . $r['case_id'])) ?>"><?= e($r['case_number']) ?></a></td><td><?= e($r['client_name']) ?></td><td><?= e($r['deceased_name']) ?></td><td><?= e($r['branch_name']) ?></td>
<td class="num"><?= e(money($r['total_cost'])) ?></td><td class="num"><?= e(money($r['total_paid'])) ?></td><td class="num"><?= e(money($r['balance'])) ?></td><td><?= badge($r['payment_status']) ?></td><td><?= badge($r['status']) ?></td><td><?= e(fmt_date($r['inquiry_date'])) ?></td><td><?= e(fmt_dt($r['updated_at'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div><p class="muted"><?= (int)$p['total'] ?> case(s)</p><?= pager($p) ?><?php endif; ?></div>
<?php require __DIR__ . '/footer.php'; ?>
