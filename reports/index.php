<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Reports';
$items = [
  ['collections.php?mode=daily', 'Daily Payment Collection', 'Payments received per day, split by method.'],
  ['collections.php?mode=monthly', 'Monthly Payment Collection', 'Payments received per month.'],
  ['collections.php?mode=history', 'Payment History', 'Every payment (including voided) in a date range.'],
  ['balances.php', 'Outstanding Balances', 'Cases that still have a remaining balance.'],
  ['cases.php?type=status', 'Funeral Cases by Status', 'Case counts and totals per arrangement status.'],
  ['cases.php?type=branch', 'Funeral Cases by Branch', 'Case counts and totals per branch.'],
  ['cases.php?type=completed', 'Completed Funeral Services', 'Cases marked Completed.'],
  ['cases.php?type=documents', 'Pending Documents', 'Documents that are Pending or Processing.'],
];
require __DIR__ . '/../includes/header.php';
?>
<div class="grid-2"><?php foreach ($items as [$href, $t, $d]): ?><a class="card" style="text-decoration:none;color:inherit" href="<?= e($href) ?>"><h2><?= e($t) ?></h2><p class="muted"><?= e($d) ?></p><span>Open report &raquo;</span></a><?php endforeach; ?></div>
<p class="muted">All reports use live database records, support date and branch filters, can be printed, and can be exported to CSV.</p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
