<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$id = (int)gv('id');
$p = q_one('SELECT p.*, s.full_name received_name FROM payments p JOIN staff s ON s.staff_id=p.received_by WHERE p.payment_id = ?', [$id]);
if (!$p) not_found('Payment');
$case = case_summary((int)$p['case_id']);
assert_case_access($case);
$branch = q_one('SELECT * FROM branches WHERE branch_id = ?', [$case['branch_id']]);
// Totals as of this payment (valid payments up to and including this one)
$paidThen = q_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE case_id = ? AND status='Valid' AND payment_id <= ?", [$p['case_id'], $id]);
$balThen = (float)$case['total_cost'] - (float)$paidThen;
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Receipt <?= (int)$id ?> — <?= e(APP_NAME) ?></title><link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"></head><body>
<div class="actions no-print" style="max-width:620px;margin:1rem auto 0;padding:0 1rem"><button class="btn btn-primary" type="button" data-print>Print receipt</button><a class="btn btn-outline" href="<?= e(url('payments/history.php?case_id=' . $p['case_id'])) ?>">Payment history</a><a class="btn btn-outline" href="<?= e(url('cases/view.php?id=' . $p['case_id'])) ?>">Case</a></div>
<div class="receipt"><h1><?= e(APP_NAME) ?></h1><div class="sub"><?= e($branch['branch_name']) ?> — <?= e($branch['address']) ?><br><strong>PAYMENT RECEIPT</strong> No. <?= str_pad((string)$id, 6, '0', STR_PAD_LEFT) ?></div>
<?php if ($p['status'] === 'Voided'): ?><p class="alert alert-error"><strong>VOIDED</strong> — <?= e($p['void_reason']) ?></p><?php endif; ?>
<table><tr><td>Case number</td><td><strong><?= e($case['case_number']) ?></strong></td></tr><tr><td>Deceased</td><td><?= e($case['deceased_name']) ?></td></tr><tr><td>Received from</td><td><?= e($case['client_name']) ?></td></tr>
<tr><td>Payment date</td><td><?= e(fmt_date($p['payment_date'])) ?></td></tr><tr><td>Payment type</td><td><?= e($p['payment_type']) ?></td></tr><tr><td>Payment method</td><td><?= e($p['payment_method']) ?><?= $p['reference_no'] ? ' (Ref: ' . e($p['reference_no']) . ')' : '' ?></td></tr>
<tr><td><strong>Amount paid</strong></td><td><strong><?= e(money($p['amount'])) ?></strong></td></tr><tr><td>Total agreed cost</td><td><?= e(money($case['total_cost'])) ?></td></tr>
<tr><td>Total paid (as of this receipt)</td><td><?= e(money($paidThen)) ?></td></tr><tr><td><strong>Remaining balance</strong></td><td><strong><?= e(money($balThen)) ?></strong></td></tr>
<?php if ($p['remarks']): ?><tr><td>Remarks</td><td><?= e($p['remarks']) ?></td></tr><?php endif; ?></table>
<div class="sign"><div>Received by: <?= e($p['received_name']) ?></div><div>Client signature</div></div>
<p class="muted" style="text-align:center;margin-top:1.5rem;font-size:.78rem">Printed <?= e(date('M d, Y h:i A')) ?></p></div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script></body></html>
