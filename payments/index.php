<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Payments';
$q = gv('q'); $method = gv('method'); $status = gv('status'); $from = gv('from'); $to = gv('to'); $bf = effective_branch();
$where = '1=1'; $params = [];
if ($q !== '') { $where .= ' AND (c.case_number LIKE ? OR cl.full_name LIKE ? OR p.reference_no LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if ($bf) { $where .= ' AND c.branch_id = ?'; $params[] = $bf; }
if (in_array($method, PAY_METHODS, true)) { $where .= ' AND p.payment_method = ?'; $params[] = $method; }
if (in_array($status, ['Valid', 'Voided'], true)) { $where .= ' AND p.status = ?'; $params[] = $status; }
if (valid_date($from)) { $where .= ' AND p.payment_date >= ?'; $params[] = $from; }
if (valid_date($to)) { $where .= ' AND p.payment_date <= ?'; $params[] = $to; }
$fr = 'FROM payments p JOIN funeral_cases c ON c.case_id=p.case_id JOIN clients cl ON cl.client_id=c.client_id JOIN staff s ON s.staff_id=p.received_by';
$total = q_val("SELECT COALESCE(SUM(p.amount),0) $fr WHERE $where AND p.status='Valid'", $params);
$pg = paginate("SELECT COUNT(*) $fr WHERE $where", "SELECT p.*, c.case_number, cl.full_name client_name, s.full_name received_name $fr WHERE $where ORDER BY p.payment_date DESC, p.payment_id DESC", $params);
require __DIR__ . '/../includes/header.php';
?>
<div class="actions"><a class="btn btn-primary" href="create.php">+ Record Payment</a></div>
<form class="filters" method="get"><div class="fg"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Case no., client, reference"></div>
<?php if (branch_scope() === null): ?><div class="fg"><label for="branch">Branch</label><select id="branch" name="branch"><option value="0">All</option><?php foreach (all_branches() as $b): ?><option value="<?= (int)$b['branch_id'] ?>" <?= $bf == $b['branch_id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="fg"><label for="method">Method</label><select id="method" name="method"><option value="">All</option><?php foreach (PAY_METHODS as $m): ?><option <?= $method === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?></select></div>
<div class="fg"><label for="status">Status</label><select id="status" name="status"><option value="">All</option><option <?= $status === 'Valid' ? 'selected' : '' ?>>Valid</option><option <?= $status === 'Voided' ? 'selected' : '' ?>>Voided</option></select></div>
<div class="fg"><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($from) ?>"></div><div class="fg"><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($to) ?>"></div>
<button class="btn">Filter</button><a class="btn btn-outline" href="index.php">Clear</a></form>
<div class="card"><?php if (!$pg['rows']): ?><p class="empty">No payments found.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Date</th><th>Case</th><th>Client</th><th>Type</th><th>Method</th><th>Reference</th><th class="num">Amount</th><th>Received by</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): ?><tr><td><?= e(fmt_date($r['payment_date'])) ?></td><td><a href="history.php?case_id=<?= (int)$r['case_id'] ?>"><?= e($r['case_number']) ?></a></td><td><?= e($r['client_name']) ?></td><td><?= e($r['payment_type']) ?></td><td><?= e($r['payment_method']) ?></td><td><?= e($r['reference_no'] ?: '—') ?></td><td class="num"><?= e(money($r['amount'])) ?></td><td><?= e($r['received_name']) ?></td><td><?= badge($r['status']) ?></td><td><a href="receipt.php?id=<?= (int)$r['payment_id'] ?>">Receipt</a></td></tr><?php endforeach; ?>
</tbody><tfoot><tr><td colspan="6">Total valid payments (all matching pages)</td><td class="num"><?= e(money($total)) ?></td><td colspan="3"></td></tr></tfoot></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
