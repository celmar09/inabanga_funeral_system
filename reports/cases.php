<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/reports.php';
require_login();
$type = in_array(gv('type'), ['status', 'branch', 'completed', 'documents'], true) ? gv('type') : 'status';
[$from, $to] = report_range(); $bf = effective_branch();
$bc = $bf ? ' AND c.branch_id = ?' : ''; $params = [$from, $to]; if ($bf) $params[] = $bf;
$dateCase = 'c.inquiry_date BETWEEN ? AND ?';
$money = []; $sums = null;
if ($type === 'status') {
    $title = 'Funeral Cases by Status'; $headers = ['Status', 'Cases', 'Total agreed cost', 'Total paid', 'Balance']; $money = [2, 3, 4]; $sums = [1, 2, 3, 4];
    $raw = q_all("SELECT c.status, COUNT(*) n, SUM(v.total_cost) tc, SUM(v.total_paid) tp, SUM(v.balance) bal FROM funeral_cases c JOIN v_payment_summary v ON v.case_id=c.case_id WHERE $dateCase$bc GROUP BY c.status ORDER BY FIELD(c.status,'Inquiry','Pending','Ongoing','Completed','Cancelled')", $params);
    $rows = array_map(fn($r) => [$r['status'], $r['n'], $r['tc'], $r['tp'], $r['bal']], $raw);
} elseif ($type === 'branch') {
    $title = 'Funeral Cases by Branch'; $headers = ['Branch', 'Cases', 'Total agreed cost', 'Total paid', 'Balance']; $money = [2, 3, 4]; $sums = [1, 2, 3, 4];
    $raw = q_all("SELECT b.branch_name, COUNT(*) n, SUM(v.total_cost) tc, SUM(v.total_paid) tp, SUM(v.balance) bal FROM funeral_cases c JOIN branches b ON b.branch_id=c.branch_id JOIN v_payment_summary v ON v.case_id=c.case_id WHERE $dateCase$bc GROUP BY b.branch_id, b.branch_name ORDER BY b.branch_id", $params);
    $rows = array_map(fn($r) => [$r['branch_name'], $r['n'], $r['tc'], $r['tp'], $r['bal']], $raw);
} elseif ($type === 'completed') {
    $title = 'Completed Funeral Services'; $headers = ['Case', 'Deceased', 'Client', 'Branch', 'Burial date', 'Total cost', 'Paid', 'Balance']; $money = [5, 6, 7];
    $raw = q_all("SELECT c.case_number, d.full_name dn, cl.full_name cn, b.branch_name, c.burial_date, v.total_cost, v.total_paid, v.balance FROM funeral_cases c JOIN deceased_persons d ON d.deceased_id=c.deceased_id JOIN clients cl ON cl.client_id=c.client_id
        JOIN branches b ON b.branch_id=c.branch_id JOIN v_payment_summary v ON v.case_id=c.case_id WHERE c.status='Completed' AND $dateCase$bc ORDER BY c.inquiry_date", $params);
    $rows = array_map(fn($r) => [$r['case_number'], $r['dn'], $r['cn'], $r['branch_name'], fmt_date($r['burial_date']), $r['total_cost'], $r['total_paid'], $r['balance']], $raw);
} else {
    $title = 'Pending Document Report'; $headers = ['Case', 'Deceased', 'Branch', 'Document', 'Reference', 'Status', 'Remarks'];
    $raw = q_all("SELECT c.case_number, d.full_name dn, b.branch_name, x.document_type, x.reference_no, x.status, x.remarks FROM case_documents x JOIN funeral_cases c ON c.case_id=x.case_id JOIN deceased_persons d ON d.deceased_id=c.deceased_id JOIN branches b ON b.branch_id=c.branch_id
        WHERE x.status IN ('Pending','Processing') AND c.status <> 'Cancelled' AND $dateCase$bc ORDER BY c.case_number, x.document_id", $params);
    $rows = array_map(fn($r) => [$r['case_number'], $r['dn'], $r['branch_name'], $r['document_type'], $r['reference_no'] ?: '', $r['status'], $r['remarks'] ?: ''], $raw);
}
if (gv('export') === 'csv') csv_output(strtolower(str_replace(' ', '_', $title)) . "_{$from}_to_{$to}.csv", $headers, $rows);
$pageTitle = $title;
require __DIR__ . '/../includes/header.php';
report_tabs('cases.php?type=' . $type); report_filters(true, ['type' => $type]);
echo '<p class="muted">Date filter applies to the case inquiry date.</p><p class="print-only"><strong>' . e($title) . '</strong> — ' . e(fmt_date($from)) . ' to ' . e(fmt_date($to)) . '</p>';
if ($sums) {
    // counts column is not money, but should still be summed in the totals row
    if (!$rows) echo '<div class="card"><p class="empty">No records match the selected filters.</p></div>';
    else {
        echo '<div class="card"><div class="table-wrap"><table><thead><tr>'; foreach ($headers as $i => $h) echo '<th' . ($i > 0 ? ' class="num"' : '') . '>' . e($h) . '</th>'; echo '</tr></thead><tbody>';
        $t = [];
        foreach ($rows as $r) { echo '<tr>'; foreach ($r as $i => $v) { if ($i === 0) echo '<td>' . e($v) . '</td>'; else { $t[$i] = ($t[$i] ?? 0) + (float)$v; echo '<td class="num">' . e(in_array($i, $money, true) ? money($v) : $v) . '</td>'; } } echo '</tr>'; }
        echo '</tbody><tfoot><tr><td>Total</td>'; foreach ($sums as $i) echo '<td class="num">' . e(in_array($i, $money, true) ? money($t[$i]) : (int)$t[$i]) . '</td>'; echo '</tr></tfoot></table></div></div>';
    }
} else report_table($headers, $rows, $money);
require __DIR__ . '/../includes/footer.php';
