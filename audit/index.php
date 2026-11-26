<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$pageTitle = 'Audit Log';
$action = gv('action'); $entity = gv('entity'); $where = '1=1'; $params = [];
if ($action !== '') { $where .= ' AND a.action = ?'; $params[] = $action; }
if ($entity !== '') { $where .= ' AND a.entity = ?'; $params[] = $entity; }
$pg = paginate("SELECT COUNT(*) FROM audit_logs a WHERE $where", "SELECT a.*, s.full_name, s.username FROM audit_logs a LEFT JOIN staff s ON s.staff_id=a.staff_id WHERE $where ORDER BY a.log_id DESC", $params, 25);
$actions = q_all('SELECT DISTINCT action FROM audit_logs ORDER BY action'); $entities = q_all('SELECT DISTINCT entity FROM audit_logs ORDER BY entity');
require __DIR__ . '/../includes/header.php';
?>
<form class="filters" method="get"><div class="fg"><label for="action">Action</label><select id="action" name="action"><option value="">All</option><?php foreach ($actions as $a): ?><option <?= $action === $a['action'] ? 'selected' : '' ?>><?= e($a['action']) ?></option><?php endforeach; ?></select></div>
<div class="fg"><label for="entity">Entity</label><select id="entity" name="entity"><option value="">All</option><?php foreach ($entities as $a): ?><option <?= $entity === $a['entity'] ? 'selected' : '' ?>><?= e($a['entity']) ?></option><?php endforeach; ?></select></div><button class="btn">Filter</button><a class="btn btn-outline" href="index.php">Clear</a></form>
<div class="card"><?php if (!$pg['rows']): ?><p class="empty">No audit entries.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>When</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): ?><tr><td><?= e(fmt_dt($r['created_at'])) ?></td><td><?= e($r['full_name'] ? $r['full_name'] . ' (' . $r['username'] . ')' : '—') ?></td><td><?= e($r['action']) ?></td><td><?= e($r['entity'] . ($r['entity_id'] ? ' #' . $r['entity_id'] : '')) ?></td><td><?= e($r['details']) ?></td><td><?= e($r['ip_address']) ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
