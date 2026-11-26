<?php
// Shared helpers for report pages
function report_range(): array
{
    $from = gv('from', date('Y-m-01')); $to = gv('to', date('Y-m-d'));
    if (!valid_date($from)) $from = date('Y-m-01');
    if (!valid_date($to)) $to = date('Y-m-d');
    if ($from > $to) [$from, $to] = [$to, $from];
    return [$from, $to];
}
function report_tabs(string $active): void
{
    $tabs = ['collections.php?mode=daily' => 'Daily collections', 'collections.php?mode=monthly' => 'Monthly collections', 'collections.php?mode=history' => 'Payment history',
             'balances.php' => 'Outstanding balances', 'cases.php?type=status' => 'Cases by status', 'cases.php?type=branch' => 'Cases by branch',
             'cases.php?type=completed' => 'Completed services', 'cases.php?type=documents' => 'Pending documents'];
    echo '<div class="tabs no-print">';
    foreach ($tabs as $href => $label) echo '<a href="' . e(url('reports/' . $href)) . '" class="' . ($href === $active ? 'active' : '') . '">' . e($label) . '</a>';
    echo '</div>';
}
/** Filter bar. $o: dates (bool), hidden (name=>value) */
function report_filters(bool $dates, array $hidden = []): void
{
    [$from, $to] = report_range(); $bf = effective_branch();
    echo '<form class="filters" method="get">';
    foreach ($hidden as $k => $v) echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    if ($dates) echo '<div class="fg"><label for="from">From</label><input type="date" id="from" name="from" value="' . e($from) . '"></div><div class="fg"><label for="to">To</label><input type="date" id="to" name="to" value="' . e($to) . '"></div>';
    if (branch_scope() === null) {
        echo '<div class="fg"><label for="branch">Branch</label><select id="branch" name="branch"><option value="0">All branches</option>';
        foreach (all_branches() as $b) echo '<option value="' . (int)$b['branch_id'] . '"' . ($bf == $b['branch_id'] ? ' selected' : '') . '>' . e($b['branch_name']) . '</option>';
        echo '</select></div>';
    }
    $q = $_GET; $q['export'] = 'csv';
    echo '<button class="btn">Apply</button><a class="btn btn-outline" href="?' . e(http_build_query($q)) . '">Export CSV</a><button class="btn btn-outline" type="button" data-print>Print</button></form>';
}
/** $moneyCols: header indexes that hold money. Adds a totals row for money columns. */
function report_table(array $headers, array $rows, array $moneyCols = [], bool $totals = true, array $sumCols = null): void
{
    if (!$rows) { echo '<div class="card"><p class="empty">No records match the selected filters.</p></div>'; return; }
    $sumCols = $sumCols ?? $moneyCols; $sum = [];
    echo '<div class="card"><div class="table-wrap"><table><thead><tr>';
    foreach ($headers as $i => $h) echo '<th' . (in_array($i, $moneyCols, true) ? ' class="num"' : '') . '>' . e($h) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>'; $i = 0;
        foreach ($r as $v) {
            if (in_array($i, $moneyCols, true)) { echo '<td class="num">' . e(money($v)) . '</td>'; $sum[$i] = ($sum[$i] ?? 0) + (float)$v; }
            else echo '<td>' . e($v) . '</td>';
            $i++;
        }
        echo '</tr>';
    }
    echo '</tbody>';
    if ($totals && $sumCols) {
        echo '<tfoot><tr>';
        foreach ($headers as $i => $h) echo $i === 0 ? '<td>Total (' . count($rows) . ' row' . (count($rows) === 1 ? '' : 's') . ')</td>' : (in_array($i, $sumCols, true) ? '<td class="num">' . e(money($sum[$i] ?? 0)) . '</td>' : '<td></td>');
        echo '</tr></tfoot>';
    }
    echo '</table></div></div>';
}
