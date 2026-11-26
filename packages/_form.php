<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$r = ['package_name' => '', 'description' => '', 'price' => '0.00', 'is_active' => 1];
if ($id) { $r = q_one('SELECT * FROM funeral_packages WHERE package_id = ?', [$id]) ?: null; if (!$r) not_found('Package'); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r['package_name'] = pv('package_name'); $r['description'] = pv('description'); $r['price'] = pv('price'); $r['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    if ($r['package_name'] === '' || mb_strlen($r['package_name']) > 120) $errors['package_name'] = 'Package name is required (max 120 characters).';
    elseif (q_one('SELECT 1 FROM funeral_packages WHERE package_name = ? AND package_id <> ?', [$r['package_name'], $id])) $errors['package_name'] = 'A package with this name already exists.';
    $price = parse_money($r['price']); if ($price === null) $errors['price'] = 'Enter a valid price (0.00 or more, max 2 decimals).';
    if (!$errors) {
        if ($id) { q_run('UPDATE funeral_packages SET package_name=?, description=?, price=?, is_active=? WHERE package_id=?', [$r['package_name'], nul($r['description']), $price, $r['is_active'], $id]); audit('package_update', 'package', $id, $r['package_name'] . ' price ' . $price); }
        else { q_run('INSERT INTO funeral_packages (package_name, description, price, is_active) VALUES (?,?,?,?)', [$r['package_name'], nul($r['description']), $price, $r['is_active']]); $id = (int)db()->lastInsertId(); audit('package_create', 'package', $id, $r['package_name']); }
        flash_set('success', 'Package saved.'); redirect('packages/index.php');
    }
}
$pageTitle = $id ? 'Edit Package' : 'Add Package';
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><form method="post" data-validate novalidate><?= csrf_field() ?><div class="form-grid">
<?php field('Package name', 'package_name', $r['package_name'], ['required' => 1, 'maxlength' => 120]);
field('Standard price (PHP)', 'price', $r['price'], ['required' => 1, 'attrs' => 'inputmode="decimal" data-money', 'help' => 'Changing this does not alter existing cases.']);
field('Description / inclusions', 'description', $r['description'], ['type' => 'textarea', 'class' => 'full', 'rows' => 4]); ?>
<div class="form-group full"><label class="check"><input type="checkbox" name="is_active" value="1" <?= $r['is_active'] ? 'checked' : '' ?>> Active (available for new cases)</label></div></div>
<button class="btn btn-primary" type="submit">Save package</button> <a class="btn btn-outline" href="index.php">Cancel</a></form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
