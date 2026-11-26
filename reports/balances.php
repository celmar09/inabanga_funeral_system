<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/reports.php';
require_login();
$bf = effective_branch();
$raw = q_all("SELECT c.case_number, cl.full_name client_name, cl.contact_number, b.branch_name, c.status, v.total_cost, v.total_paid, v.balance
   FROM v_payment_summary v JOIN funeral_cases c ON c.case_id=v.case_id JOIN clients cl ON cl.client_id=c.client_id JOIN branches b ON b.branch_id=c.branch_id
   WHERE v.balance > 0 AND c.status <> 'Cancelled'" . ($bf ? ' AND c.branch_id = ?' : '') . ' ORDER BY v.balance DESC', $bf ? [$bf] : []);
$headers = ['Case', 'Client', 'Contact', 'Branch', 'Status', 'Total cost', 'Paid', 'Balance'];
$rows = array_map(fn($r) => [$r['case_number'], $r['client_name'], $r['contact_number'], $r['branch_name'], $r['status'], $r['total_cost'], $r['total_paid'], $r['balance']], $raw);
if (gv('export') === 'csv') csv_output('outstanding_balances_' . date('Y-m-d') . '.csv', $headers, $rows);
$pageTitle = 'Outstanding Balances';
require __DIR__ . '/../includes/header.php';
report_tabs('balances.php'); report_filters(false);
report_table($headers, $rows, [5, 6, 7]);
require __DIR__ . '/../includes/footer.php';
