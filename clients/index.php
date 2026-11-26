<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Clients';
$q = gv('q'); $where = '1=1'; $params = [];
if ($q !== '') { $where .= ' AND (c.full_name LIKE ? OR c.contact_number LIKE ?)'; $params = ["%$q%", "%$q%"]; }
$p = paginate("SELECT COUNT(*) FROM clients c WHERE $where",
  "SELECT c.*, (SELECT COUNT(*) FROM funeral_cases f WHERE f.client_id=c.client_id) AS case_count FROM clients c WHERE $where ORDER BY c.created_at DESC, c.client_id DESC", $params);
require __DIR__ . '/../includes/header.php';
?>
<div class="actions"><a class="btn btn-primary" href="create.php">+ Register Client</a></div>
<form class="filters" method="get"><div class="fg"><label for="q">Search name or contact number</label><input id="q" name="q" value="<?= e($q) ?>"></div>
<button class="btn">Search</button><?php if ($q !== ''): ?><a class="btn btn-outline" href="index.php">Clear</a><?php endif; ?></form>
<div class="card"><?php if (!$p['rows']): ?><p class="empty">No clients found.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Name</th><th>Relationship</th><th>Contact</th><th>Address</th><th class="num">Cases</th><th>Registered</th><th></th></tr></thead><tbody>
<?php foreach ($p['rows'] as $r): ?><tr><td><a href="view.php?id=<?= (int)$r['client_id'] ?>"><?= e($r['full_name']) ?></a></td><td><?= e($r['relationship']) ?></td><td><?= e($r['contact_number']) ?></td><td><?= e($r['address']) ?></td><td class="num"><?= (int)$r['case_count'] ?></td><td><?= e(fmt_date($r['created_at'])) ?></td>
<td><a href="view.php?id=<?= (int)$r['client_id'] ?>">View</a> · <a href="edit.php?id=<?= (int)$r['client_id'] ?>">Edit</a></td></tr><?php endforeach; ?>
</tbody></table></div><p class="muted"><?= (int)$p['total'] ?> client(s)</p><?= pager($p) ?><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
