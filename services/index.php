<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Funeral Services';
$rows = q_all('SELECT s.*, (SELECT COUNT(*) FROM case_services cs WHERE cs.service_id=s.service_id) uses FROM funeral_services s ORDER BY s.is_active DESC, s.service_name');
require __DIR__ . '/../includes/header.php';
?>
<?php if (is_admin()): ?><div class="actions"><a class="btn btn-primary" href="create.php">+ Add Service</a></div><?php endif; ?>
<p class="alert alert-info">Standard prices are placeholders the administrator can update. The agreed price is stored on each case when a service is added.</p>
<div class="card"><?php if (!$rows): ?><p class="empty">No services yet.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Service</th><th>Description</th><th class="num">Standard price</th><th>Status</th><th class="num">Times used</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['service_name']) ?></strong></td><td><?= e($r['description']) ?></td><td class="num"><?= e(money($r['standard_price'])) ?></td><td><?= badge($r['is_active'] ? 'Active' : 'Inactive') ?></td><td class="num"><?= (int)$r['uses'] ?></td><?php if (is_admin()): ?><td><a href="edit.php?id=<?= (int)$r['service_id'] ?>">Edit</a></td><?php endif; ?></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
