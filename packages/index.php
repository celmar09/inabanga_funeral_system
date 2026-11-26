<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Funeral Packages';
$rows = q_all('SELECT p.*, (SELECT COUNT(*) FROM funeral_cases c WHERE c.package_id=p.package_id) uses FROM funeral_packages p ORDER BY p.is_active DESC, p.package_name');
require __DIR__ . '/../includes/header.php';
?>
<?php if (is_admin()): ?><div class="actions"><a class="btn btn-primary" href="create.php">+ Add Package</a></div><?php endif; ?>
<p class="alert alert-info">Prices shown are standard (configurable) prices. Each case keeps the agreed price it was created with, even if the standard price changes later.</p>
<div class="card"><?php if (!$rows): ?><p class="empty">No packages yet.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Package</th><th>Description</th><th class="num">Standard price</th><th>Status</th><th class="num">Used in cases</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['package_name']) ?></strong></td><td><?= e($r['description']) ?></td><td class="num"><?= e(money($r['price'])) ?></td><td><?= badge($r['is_active'] ? 'Active' : 'Inactive') ?></td><td class="num"><?= (int)$r['uses'] ?></td><?php if (is_admin()): ?><td><a href="edit.php?id=<?= (int)$r['package_id'] ?>">Edit</a></td><?php endif; ?></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
