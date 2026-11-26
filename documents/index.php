<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Documents & Permits';
$st = gv('status'); $q = gv('q'); $bf = effective_branch();
$where = '1=1'; $params = [];
if ($st === 'open') $where .= " AND d.status IN ('Pending','Processing')";
elseif (in_array($st, DOC_STATUSES, true)) { $where .= ' AND d.status = ?'; $params[] = $st; }
if ($q !== '') { $where .= ' AND (c.case_number LIKE ? OR dp.full_name LIKE ? OR d.reference_no LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if ($bf) { $where .= ' AND c.branch_id = ?'; $params[] = $bf; }
$from = 'FROM case_documents d JOIN funeral_cases c ON c.case_id=d.case_id JOIN deceased_persons dp ON dp.deceased_id=c.deceased_id';
$p = paginate("SELECT COUNT(*) $from WHERE $where", "SELECT d.*, c.case_number, c.status case_status, dp.full_name deceased_name $from WHERE $where ORDER BY d.updated_at DESC", $params);
$pendingCases = q_all("SELECT c.case_id, c.case_number, dp.full_name deceased_name, COUNT(*) pending_docs FROM case_documents d JOIN funeral_cases c ON c.case_id=d.case_id JOIN deceased_persons dp ON dp.deceased_id=c.deceased_id
   WHERE d.status IN ('Pending','Processing') AND c.status NOT IN ('Cancelled','Completed')" . ($bf ? ' AND c.branch_id = ?' : '') . ' GROUP BY c.case_id, c.case_number, dp.full_name ORDER BY pending_docs DESC LIMIT 10', $bf ? [$bf] : []);
require __DIR__ . '/../includes/header.php';
?>
<div class="actions"><a class="btn btn-primary" href="create.php">+ Add Document</a></div>
<?php if ($pendingCases): ?><div class="card"><h2>Active cases with pending requirements</h2><div class="table-wrap"><table><thead><tr><th>Case</th><th>Deceased</th><th class="num">Pending / processing</th></tr></thead><tbody>
<?php foreach ($pendingCases as $r): ?><tr><td><a href="../cases/view.php?id=<?= (int)$r['case_id'] ?>"><?= e($r['case_number']) ?></a></td><td><?= e($r['deceased_name']) ?></td><td class="num"><?= (int)$r['pending_docs'] ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<form class="filters" method="get"><div class="fg"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Case no., deceased, reference"></div>
<div class="fg"><label for="status">Status</label><select id="status" name="status"><option value="">All</option><option value="open" <?= $st === 'open' ? 'selected' : '' ?>>Open (Pending / Processing)</option><?php foreach (DOC_STATUSES as $s): ?><option <?= $st === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
<?php if (branch_scope() === null): ?><div class="fg"><label for="branch">Branch</label><select id="branch" name="branch"><option value="0">All</option><?php foreach (all_branches() as $b): ?><option value="<?= (int)$b['branch_id'] ?>" <?= $bf == $b['branch_id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<button class="btn">Filter</button><a class="btn btn-outline" href="index.php">Clear</a></form>
<div class="card"><?php if (!$p['rows']): ?><p class="empty">No documents found.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Case</th><th>Deceased</th><th>Document</th><th>Reference no.</th><th>Status</th><th>Submitted</th><th>Remarks</th><th></th></tr></thead><tbody>
<?php foreach ($p['rows'] as $r): ?><tr><td><a href="../cases/view.php?id=<?= (int)$r['case_id'] ?>"><?= e($r['case_number']) ?></a></td><td><?= e($r['deceased_name']) ?></td><td><?= e($r['document_type']) ?></td><td><?= e($r['reference_no'] ?: '—') ?></td><td><?= badge($r['status']) ?></td><td><?= e(fmt_date($r['date_submitted'])) ?></td><td><?= e($r['remarks']) ?></td><td><a href="edit.php?id=<?= (int)$r['document_id'] ?>">Update</a></td></tr><?php endforeach; ?>
</tbody></table></div><p class="muted"><?= (int)$p['total'] ?> document(s)</p><?= pager($p) ?><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
