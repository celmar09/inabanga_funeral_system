<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$id = (int)gv('case_id');
$case = case_summary($id) ?: null;
if (!$case) not_found('Funeral case');
assert_case_access($case);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_admin()) forbid('Only administrators can void payments.');
    $reason = pv('void_reason'); $pid = (int)pv('payment_id');
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) flash_set('error', 'A reason of 5 to 255 characters is required to void a payment.');
    else {
        db()->beginTransaction();
        $pay = q_one('SELECT * FROM payments WHERE payment_id = ? AND case_id = ? FOR UPDATE', [$pid, $id]);
        if ($pay && $pay['status'] === 'Valid') {
            q_run("UPDATE payments SET status='Voided', void_reason=?, voided_by=?, voided_at=NOW() WHERE payment_id=?", [$reason, current_user()['staff_id'], $pid]);
            audit('payment_void', 'payment', $pid, $case['case_number'] . ': voided ' . $pay['amount'] . ' — ' . $reason);
            db()->commit(); flash_set('success', 'Payment voided. The balance has been recalculated.');
        } else { db()->rollBack(); flash_set('error', 'Payment not found or already voided.'); }
    }
    redirect('payments/history.php?case_id=' . $id);
}
$pageTitle = 'Payment History — ' . $case['case_number'];
$pays = q_all('SELECT p.*, s.full_name received_name, vs.full_name voided_name FROM payments p JOIN staff s ON s.staff_id=p.received_by LEFT JOIN staff vs ON vs.staff_id=p.voided_by WHERE p.case_id = ? ORDER BY p.payment_date, p.payment_id', [$id]);
require __DIR__ . '/../includes/header.php';
?>
<div class="actions"><?php if ($case['status'] !== 'Cancelled'): ?><a class="btn btn-primary" href="create.php?case_id=<?= $id ?>">+ Record payment</a><?php endif; ?><a class="btn btn-outline" href="../cases/view.php?id=<?= $id ?>">Back to case</a><button class="btn btn-outline" type="button" data-print>Print</button></div>
<div class="card"><h2><?= e($case['case_number']) ?> — <?= e($case['deceased_name']) ?></h2><p class="muted">Client: <?= e($case['client_name']) ?> · Branch: <?= e($case['branch_name']) ?> · <?= badge($case['payment_status']) ?></p></div>
<div class="summary"><div><span>Total agreed cost</span><strong><?= e(money($case['total_cost'])) ?></strong></div><div><span>Total paid</span><strong><?= e(money($case['total_paid'])) ?></strong></div><div><span>Remaining balance</span><strong><?= e(money($case['balance'])) ?></strong></div></div>
<div class="card"><?php if (!$pays): ?><p class="empty">No payments have been recorded for this case.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>#</th><th>Date</th><th>Type</th><th>Method</th><th>Reference</th><th class="num">Amount</th><th>Received by</th><th>Status</th><th class="no-print"></th></tr></thead><tbody>
<?php foreach ($pays as $p): ?><tr><td><?= (int)$p['payment_id'] ?></td><td><?= e(fmt_date($p['payment_date'])) ?></td><td><?= e($p['payment_type']) ?></td><td><?= e($p['payment_method']) ?></td><td><?= e($p['reference_no'] ?: '—') ?></td><td class="num"><?= e(money($p['amount'])) ?></td><td><?= e($p['received_name']) ?></td>
<td><?= badge($p['status']) ?><?php if ($p['status'] === 'Voided'): ?><br><small class="muted"><?= e($p['void_reason']) ?> (<?= e($p['voided_name']) ?>, <?= e(fmt_dt($p['voided_at'])) ?>)</small><?php endif; ?></td>
<td class="no-print"><a href="receipt.php?id=<?= (int)$p['payment_id'] ?>">Receipt</a>
<?php if (is_admin() && $p['status'] === 'Valid'): ?><form method="post" class="inline" data-confirm="Void this payment? This cannot be undone and will be logged."><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['payment_id'] ?>"><input name="void_reason" placeholder="Reason for voiding" required minlength="5" maxlength="255" style="width:170px"> <button class="btn btn-sm btn-danger" type="submit">Void</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
