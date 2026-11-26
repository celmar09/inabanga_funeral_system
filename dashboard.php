<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pageTitle = 'Dashboard';
$bf = effective_branch();
$bc = $bf ? ' AND c.branch_id = ?' : '';  $bp = $bf ? [$bf] : [];
$vb = $bf ? ' AND v.branch_id = ?' : '';

$stats = [
  ['Registered Clients', q_val('SELECT COUNT(*) FROM clients'), ''],
  ['Deceased Records', q_val('SELECT COUNT(*) FROM deceased_persons'), ''],
  ['Funeral Cases', q_val("SELECT COUNT(*) FROM funeral_cases c WHERE 1=1$bc", $bp), ''],
  ['Ongoing Arrangements', q_val("SELECT COUNT(*) FROM funeral_cases c WHERE c.status='Ongoing'$bc", $bp), ''],
  ['Completed Services', q_val("SELECT COUNT(*) FROM funeral_cases c WHERE c.status='Completed'$bc", $bp), ''],
  ['Payments Collected', money(q_val("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN funeral_cases c ON c.case_id=p.case_id WHERE p.status='Valid'$bc", $bp)), 'gold'],
  ['Outstanding Balances', money(q_val("SELECT COALESCE(SUM(GREATEST(v.balance,0)),0) FROM v_payment_summary v WHERE v.status<>'Cancelled'$vb", $bp)), 'gold'],
  ['Pending Documents', q_val("SELECT COUNT(*) FROM case_documents d JOIN funeral_cases c ON c.case_id=d.case_id WHERE d.status IN ('Pending','Processing') AND c.status<>'Cancelled'$bc", $bp), ''],
];
$recentCases = q_all("SELECT c.case_id,c.case_number,c.inquiry_date,c.status,cl.full_name client_name,d.full_name deceased_name,b.branch_name
    FROM funeral_cases c JOIN clients cl ON cl.client_id=c.client_id JOIN deceased_persons d ON d.deceased_id=c.deceased_id JOIN branches b ON b.branch_id=c.branch_id
    WHERE 1=1$bc ORDER BY c.created_at DESC, c.case_id DESC LIMIT 6", $bp);
$recentPays = q_all("SELECT p.payment_id,p.payment_date,p.amount,p.payment_method,p.status,c.case_number,c.case_id
    FROM payments p JOIN funeral_cases c ON c.case_id=p.case_id WHERE 1=1$bc ORDER BY p.created_at DESC, p.payment_id DESC LIMIT 6", $bp);
$pendDocs = q_all("SELECT d.document_id,d.document_type,d.status,c.case_number,c.case_id
    FROM case_documents d JOIN funeral_cases c ON c.case_id=d.case_id WHERE d.status IN ('Pending','Processing') AND c.status<>'Cancelled'$bc ORDER BY d.created_at DESC LIMIT 6", $bp);
$branchStats = q_all("SELECT b.branch_id,b.branch_name,
      (SELECT COUNT(*) FROM funeral_cases c WHERE c.branch_id=b.branch_id) cases_total,
      (SELECT COUNT(*) FROM funeral_cases c WHERE c.branch_id=b.branch_id AND c.status IN ('Inquiry','Pending','Ongoing')) cases_open,
      (SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN funeral_cases c ON c.case_id=p.case_id WHERE c.branch_id=b.branch_id AND p.status='Valid') collected,
      (SELECT COALESCE(SUM(GREATEST(v.balance,0)),0) FROM v_payment_summary v WHERE v.branch_id=b.branch_id AND v.status<>'Cancelled') outstanding
    FROM branches b WHERE b.is_active=1" . ($bf ? ' AND b.branch_id = ?' : '') . ' ORDER BY b.branch_id', $bp);
require __DIR__ . '/includes/header.php';
?>
<?php if (is_admin()): ?>
<form method="get" class="filters"><label for="branch">Branch view</label>
  <select id="branch" name="branch" data-autosubmit><option value="0">All branches</option>
  <?php foreach (all_branches() as $b): ?><option value="<?= (int)$b['branch_id'] ?>" <?= $bf == $b['branch_id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select>
  <noscript><button class="btn btn-sm">Apply</button></noscript></form>
<?php elseif ($bf): ?><p class="muted">Showing records for your branch.</p><?php endif; ?>

<div class="stats">
<?php foreach ($stats as [$label, $val, $cls]): ?>
  <div class="stat <?= e($cls) ?>"><span class="stat-label"><?= e($label) ?></span><span class="stat-value"><?= e($val) ?></span></div>
<?php endforeach; ?>
</div>

<div class="grid-2">
  <section class="card"><div class="card-head"><h2>Recent Funeral Transactions</h2><a href="<?= e(url('transactions.php')) ?>">View all</a></div>
    <?php if (!$recentCases): ?><p class="empty">No funeral cases yet.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Case</th><th>Deceased</th><th>Client</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($recentCases as $r): ?><tr><td><a href="<?= e(url('cases/view.php?id=' . $r['case_id'])) ?>"><?= e($r['case_number']) ?></a></td><td><?= e($r['deceased_name']) ?></td><td><?= e($r['client_name']) ?></td><td><?= badge($r['status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></section>
  <section class="card"><div class="card-head"><h2>Recent Payments</h2><a href="<?= e(url('payments/index.php')) ?>">View all</a></div>
    <?php if (!$recentPays): ?><p class="empty">No payments recorded yet.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Date</th><th>Case</th><th class="num">Amount</th><th>Method</th><th></th></tr></thead><tbody>
    <?php foreach ($recentPays as $r): ?><tr><td><?= e(fmt_date($r['payment_date'])) ?></td><td><a href="<?= e(url('payments/history.php?case_id=' . $r['case_id'])) ?>"><?= e($r['case_number']) ?></a></td><td class="num"><?= e(money($r['amount'])) ?></td><td><?= e($r['payment_method']) ?></td><td><?= $r['status'] === 'Voided' ? badge('Voided') : '<a href="' . e(url('payments/receipt.php?id=' . $r['payment_id'])) . '">Receipt</a>' ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></section>
  <section class="card"><div class="card-head"><h2>Pending Documents</h2><a href="<?= e(url('documents/index.php?status=open')) ?>">View all</a></div>
    <?php if (!$pendDocs): ?><p class="empty">No pending documents.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Case</th><th>Document</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($pendDocs as $r): ?><tr><td><a href="<?= e(url('cases/view.php?id=' . $r['case_id'])) ?>"><?= e($r['case_number']) ?></a></td><td><?= e($r['document_type']) ?></td><td><?= badge($r['status']) ?></td><td><a href="<?= e(url('documents/edit.php?id=' . $r['document_id'])) ?>">Update</a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></section>
  <section class="card"><h2>Branch Statistics</h2>
    <div class="table-wrap"><table><thead><tr><th>Branch</th><th class="num">Cases</th><th class="num">Open</th><th class="num">Collected</th><th class="num">Outstanding</th></tr></thead><tbody>
    <?php foreach ($branchStats as $r): ?><tr><td><?= e($r['branch_name']) ?></td><td class="num"><?= (int)$r['cases_total'] ?></td><td class="num"><?= (int)$r['cases_open'] ?></td><td class="num"><?= e(money($r['collected'])) ?></td><td class="num"><?= e(money($r['outstanding'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
