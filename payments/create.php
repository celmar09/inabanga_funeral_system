<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Record Payment';
$p = ['case_id' => gv('case_id'), 'payment_date' => date('Y-m-d'), 'amount' => '', 'payment_method' => 'Cash', 'payment_type' => 'Down Payment', 'reference_no' => '', 'remarks' => '', 'confirm_overpay' => ''];
$token = bin2hex(random_bytes(16));
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['case_id', 'payment_date', 'amount', 'payment_method', 'payment_type', 'reference_no', 'remarks'] as $k) $p[$k] = pv($k);
    $p['confirm_overpay'] = isset($_POST['confirm_overpay']) ? '1' : '';
    $tok = pv('token'); $token = preg_match('/^[a-f0-9]{32}$/', $tok) ? $tok : $token;
    $amount = parse_money($p['amount']);
    $case = q_one('SELECT case_id, case_number, branch_id, status FROM funeral_cases WHERE case_id = ?', [(int)$p['case_id']]);
    if (!$case) $errors['case_id'] = 'Select a valid funeral case.';
    else { assert_case_access($case); if ($case['status'] === 'Cancelled') $errors['case_id'] = 'Payments cannot be recorded for a cancelled case.'; }
    if ($amount === null) $errors['amount'] = 'Enter a valid amount with at most 2 decimals.';
    elseif ((float)$amount <= 0) $errors['amount'] = 'Payment amount must be greater than zero.';
    if (!valid_date($p['payment_date'])) $errors['payment_date'] = 'A valid payment date is required.';
    elseif ($p['payment_date'] > date('Y-m-d')) $errors['payment_date'] = 'Payment date cannot be in the future.';
    if (!in_array($p['payment_method'], PAY_METHODS, true)) $errors['payment_method'] = 'Select a payment method.';
    if (!in_array($p['payment_type'], PAY_TYPES, true)) $errors['payment_type'] = 'Select a payment type.';
    if (in_array($p['payment_method'], ['GCash', 'Bank Transfer'], true) && $p['reference_no'] === '') $errors['reference_no'] = 'A reference number is required for GCash and bank transfers.';
    if (mb_strlen($p['reference_no']) > 80) $errors['reference_no'] = 'Maximum 80 characters.';
    if (mb_strlen($p['remarks']) > 255) $errors['remarks'] = 'Maximum 255 characters.';
    if (!$errors) {
        if (q_one('SELECT payment_id FROM payments WHERE idempotency_token = ?', [$token])) { flash_set('info', 'This payment was already recorded (duplicate submission ignored).'); redirect('payments/history.php?case_id=' . $case['case_id']); }
        try {
            db()->beginTransaction();
            q_one('SELECT case_id FROM funeral_cases WHERE case_id = ? FOR UPDATE', [$case['case_id']]);   // serialize payments per case
            $sum = q_one('SELECT total_cost, total_paid, balance FROM v_payment_summary WHERE case_id = ?', [$case['case_id']]);
            $after = (float)$sum['total_paid'] + (float)$amount;
            if ($after > (float)$sum['total_cost'] + 0.004 && $p['confirm_overpay'] !== '1') {
                db()->rollBack();
                $errors['amount'] = 'This payment exceeds the remaining balance of ' . money(max(0, $sum['balance'])) . '. Tick the confirmation box below if an overpayment is intended.';
            } else {
                q_run('INSERT INTO payments (case_id, payment_date, amount, payment_method, payment_type, received_by, reference_no, remarks, idempotency_token) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$case['case_id'], $p['payment_date'], $amount, $p['payment_method'], $p['payment_type'], current_user()['staff_id'], nul($p['reference_no']), nul($p['remarks']), $token]);
                $pid = (int)db()->lastInsertId();
                audit('payment_create', 'payment', $pid, $case['case_number'] . ': ' . $p['payment_type'] . ' ' . $amount . ' via ' . $p['payment_method']);
                db()->commit();
                flash_set('success', 'Payment of ' . money($amount) . ' recorded.');
                redirect('payments/receipt.php?id=' . $pid);
            }
        } catch (PDOException $ex) {
            if (db()->inTransaction()) db()->rollBack();
            if ($ex->getCode() === '23000' && strpos($ex->getMessage(), 'uq_payment_token') !== false) { flash_set('info', 'This payment was already recorded (duplicate submission ignored).'); redirect('payments/history.php?case_id=' . $case['case_id']); }
            throw $ex;
        }
    }
}
$cases = []; $cs = branch_scope();
foreach (q_all("SELECT c.case_id, c.case_number, dp.full_name FROM funeral_cases c JOIN deceased_persons dp ON dp.deceased_id=c.deceased_id WHERE c.status <> 'Cancelled'" . ($cs ? ' AND c.branch_id = ?' : '') . ' ORDER BY c.case_id DESC LIMIT 500', $cs ? [$cs] : []) as $r) $cases[$r['case_id']] = $r['case_number'] . ' — ' . $r['full_name'];
$sel = $p['case_id'] !== '' ? case_summary((int)$p['case_id']) : null;
if ($sel && branch_scope() !== null && (int)$sel['branch_id'] !== branch_scope()) $sel = null;
require __DIR__ . '/../includes/header.php';
?>
<?php if ($sel): ?><div class="summary"><div><span>Case</span><strong><?= e($sel['case_number']) ?></strong></div><div><span>Total agreed cost</span><strong><?= e(money($sel['total_cost'])) ?></strong></div><div><span>Paid so far</span><strong><?= e(money($sel['total_paid'])) ?></strong></div><div><span>Remaining balance</span><strong><?= e(money($sel['balance'])) ?></strong></div></div>
<p class="muted">Balances are always recalculated by the server when you save.</p><?php endif; ?>
<div class="card"><form method="post" data-validate novalidate><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>"><div class="form-grid">
<?php field('Funeral case', 'case_id', $p['case_id'], ['type' => 'select', 'options' => $cases, 'blank' => '— Select case —', 'required' => 1, 'class' => 'full']);
field('Payment date', 'payment_date', $p['payment_date'], ['type' => 'date', 'required' => 1, 'attrs' => 'max="' . date('Y-m-d') . '"']);
field('Amount (PHP)', 'amount', $p['amount'], ['required' => 1, 'attrs' => 'inputmode="decimal" data-money']);
field('Payment method', 'payment_method', $p['payment_method'], ['type' => 'select', 'options' => opts(PAY_METHODS), 'required' => 1]);
field('Payment type', 'payment_type', $p['payment_type'], ['type' => 'select', 'options' => opts(PAY_TYPES), 'required' => 1]);
field('Reference number', 'reference_no', $p['reference_no'], ['maxlength' => 80, 'help' => 'Required for GCash and bank transfer.']);
field('Remarks', 'remarks', $p['remarks'], ['maxlength' => 255]); ?>
<div class="form-group full"><label class="check"><input type="checkbox" name="confirm_overpay" value="1" <?= $p['confirm_overpay'] ? 'checked' : '' ?>> I confirm this payment may exceed the remaining balance (overpayment)</label></div></div>
<p class="muted">Received by: <?= e(current_user()['full_name']) ?></p>
<button class="btn btn-primary" type="submit">Record payment</button> <a class="btn btn-outline" href="index.php">Cancel</a></form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
