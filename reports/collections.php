<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/reports.php';
require_login();
$mode = in_array(gv('mode'), ['daily', 'monthly', 'history'], true) ? gv('mode') : 'daily';
[$from, $to] = report_range(); $bf = effective_branch();
$bc = $bf ? ' AND c.branch_id = ?' : ''; $params = [$from, $to]; if ($bf) $params[] = $bf;
$base = 'FROM payments p JOIN funeral_cases c ON c.case_id=p.case_id WHERE p.payment_date BETWEEN ? AND ?' . $bc;
if ($mode === 'daily') {
    $title = 'Daily Payment Collection'; $headers = ['Date', 'Payments', 'Cash', 'GCash', 'Bank Transfer', 'Other', 'Total']; $money = [2, 3, 4, 5, 6];
    $raw = q_all("SELECT p.payment_date d, COUNT(*) n, SUM(CASE WHEN p.payment_method='Cash' THEN p.amount ELSE 0 END) cash, SUM(CASE WHEN p.payment_method='GCash' THEN p.amount ELSE 0 END) gc,
        SUM(CASE WHEN p.payment_method='Bank Transfer' THEN p.amount ELSE 0 END) bt, SUM(CASE WHEN p.payment_method='Other' THEN p.amount ELSE 0 END) ot, SUM(p.amount) tot $base AND p.status='Valid' GROUP BY p.payment_date ORDER BY p.payment_date", $params);
    $rows = array_map(fn($r) => [fmt_date($r['d']), $r['n'], $r['cash'], $r['gc'], $r['bt'], $r['ot'], $r['tot']], $raw);
    $active = 'collections.php?mode=daily';
} elseif ($mode === 'monthly') {
    $title = 'Monthly Payment Collection'; $headers = ['Month', 'Payments', 'Cash', 'GCash', 'Bank Transfer', 'Other', 'Total']; $money = [2, 3, 4, 5, 6];
    $raw = q_all("SELECT DATE_FORMAT(p.payment_date,'%Y-%m') m, COUNT(*) n, SUM(CASE WHEN p.payment_method='Cash' THEN p.amount ELSE 0 END) cash, SUM(CASE WHEN p.payment_method='GCash' THEN p.amount ELSE 0 END) gc,
        SUM(CASE WHEN p.payment_method='Bank Transfer' THEN p.amount ELSE 0 END) bt, SUM(CASE WHEN p.payment_method='Other' THEN p.amount ELSE 0 END) ot, SUM(p.amount) tot $base AND p.status='Valid' GROUP BY m ORDER BY m", $params);
    $rows = array_map(fn($r) => [date('F Y', strtotime($r['m'] . '-01')), $r['n'], $r['cash'], $r['gc'], $r['bt'], $r['ot'], $r['tot']], $raw);
    $active = 'collections.php?mode=monthly';
} else {
    $title = 'Payment History Report'; $headers = ['Date', 'Case', 'Client', 'Type', 'Method', 'Reference', 'Received by', 'Status', 'Amount']; $money = [8];
    $raw = q_all("SELECT p.payment_date, c.case_number, cl.full_name client_name, p.payment_type, p.payment_method, p.reference_no, s.full_name rb, p.status, p.amount
        FROM payments p JOIN funeral_cases c ON c.case_id=p.case_id JOIN clients cl ON cl.client_id=c.client_id JOIN staff s ON s.staff_id=p.received_by WHERE p.payment_date BETWEEN ? AND ?$bc ORDER BY p.payment_date, p.payment_id", $params);
    $rows = array_map(fn($r) => [fmt_date($r['payment_date']), $r['case_number'], $r['client_name'], $r['payment_type'], $r['payment_method'], $r['reference_no'] ?: '', $r['rb'], $r['status'], $r['status'] === 'Valid' ? $r['amount'] : 0], $raw);
    $active = 'collections.php?mode=history';
}
if (gv('export') === 'csv') csv_output(str_replace(' ', '_', strtolower($title)) . "_{$from}_to_{$to}.csv", $headers, $rows);
$pageTitle = $title;
require __DIR__ . '/../includes/header.php';
report_tabs($active); report_filters(true, ['mode' => $mode]);
echo '<p class="print-only"><strong>' . e($title) . '</strong> — ' . e(fmt_date($from)) . ' to ' . e(fmt_date($to)) . '</p>';
report_table($headers, $rows, $money);
if ($mode === 'history') echo '<p class="muted">Voided payments are listed but excluded from the total.</p>';
require __DIR__ . '/../includes/footer.php';
