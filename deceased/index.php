<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Deceased Records';
$q = gv('q'); $where = '1=1'; $params = [];
if ($q !== '') { $where .= ' AND (d.full_name LIKE ? OR d.death_certificate_no LIKE ? OR c.full_name LIKE ?)'; $params = ["%$q%", "%$q%", "%$q%"]; }
$p = paginate("SELECT COUNT(*) FROM deceased_persons d JOIN clients c ON c.client_id=d.client_id WHERE $where",
 "SELECT d.*, c.full_name client_name, (SELECT f.case_number FROM funeral_cases f WHERE f.deceased_id=d.deceased_id) case_number, (SELECT f.case_id FROM funeral_cases f WHERE f.deceased_id=d.deceased_id) case_id
  FROM deceased_persons d JOIN clients c ON c.client_id=d.client_id WHERE $where ORDER BY d.created_at DESC, d.deceased_id DESC", $params);
require __DIR__ . '/../includes/header.php';
?>
<div class="actions"><a class="btn btn-primary" href="create.php">+ Add Deceased Record</a></div>
<form class="filters" method="get"><div class="fg"><label for="q">Search name, certificate no. or client</label><input id="q" name="q" value="<?= e($q) ?>"></div><button class="btn">Search</button><?php if ($q !== ''): ?><a class="btn btn-outline" href="index.php">Clear</a><?php endif; ?></form>
<div class="card"><?php if (!$p['rows']): ?><p class="empty">No deceased records found.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Name</th><th>Date of death</th><th>Place</th><th>Certificate no.</th><th>Client</th><th>Case</th><th></th></tr></thead><tbody>
<?php foreach ($p['rows'] as $r): ?><tr><td><a href="view.php?id=<?= (int)$r['deceased_id'] ?>"><?= e($r['full_name']) ?></a></td><td><?= e(fmt_date($r['date_of_death'])) ?></td><td><?= e($r['place_of_death'] ?: '—') ?></td><td><?= e($r['death_certificate_no'] ?: '—') ?></td><td><?= e($r['client_name']) ?></td>
<td><?= $r['case_id'] ? '<a href="../cases/view.php?id=' . (int)$r['case_id'] . '">' . e($r['case_number']) . '</a>' : '—' ?></td><td><a href="view.php?id=<?= (int)$r['deceased_id'] ?>">View</a> · <a href="edit.php?id=<?= (int)$r['deceased_id'] ?>">Edit</a></td></tr><?php endforeach; ?>
</tbody></table></div><p class="muted"><?= (int)$p['total'] ?> record(s)</p><?= pager($p) ?><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
