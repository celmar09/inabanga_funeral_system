<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$r = ['service_name' => '', 'description' => '', 'standard_price' => '0.00', 'is_active' => 1];
if ($id) { $r = q_one('SELECT * FROM funeral_services WHERE service_id = ?', [$id]) ?: null; if (!$r) not_found('Service'); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r['service_name'] = pv('service_name'); $r['description'] = pv('description'); $r['standard_price'] = pv('standard_price'); $r['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    if ($r['service_name'] === '' || mb_strlen($r['service_name']) > 150) $errors['service_name'] = 'Service name is required (max 150 characters).';
    elseif (q_one('SELECT 1 FROM funeral_services WHERE service_name = ? AND service_id <> ?', [$r['service_name'], $id])) $errors['service_name'] = 'A service with this name already exists.';
    $price = parse_money($r['standard_price']); if ($price === null) $errors['standard_price'] = 'Enter a valid price (0.00 or more, max 2 decimals).';
    if (!$errors) {
        if ($id) { q_run('UPDATE funeral_services SET service_name=?, description=?, standard_price=?, is_active=? WHERE service_id=?', [$r['service_name'], nul($r['description']), $price, $r['is_active'], $id]); audit('service_update', 'service', $id, $r['service_name'] . ' price ' . $price); }
        else { q_run('INSERT INTO funeral_services (service_name, description, standard_price, is_active) VALUES (?,?,?,?)', [$r['service_name'], nul($r['description']), $price, $r['is_active']]); $id = (int)db()->lastInsertId(); audit('service_create', 'service', $id, $r['service_name']); }
        flash_set('success', 'Service saved.'); redirect('services/index.php');
    }
}
$pageTitle = $id ? 'Edit Service' : 'Add Service';
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><form method="post" data-validate novalidate><?= csrf_field() ?><div class="form-grid">
<?php field('Service name', 'service_name', $r['service_name'], ['required' => 1, 'maxlength' => 150]);
field('Standard price (PHP)', 'standard_price', $r['standard_price'], ['required' => 1, 'attrs' => 'inputmode="decimal" data-money', 'help' => 'Changing this does not alter existing cases.']);
field('Description', 'description', $r['description'], ['type' => 'textarea', 'class' => 'full', 'rows' => 3]); ?>
<div class="form-group full"><label class="check"><input type="checkbox" name="is_active" value="1" <?= $r['is_active'] ? 'checked' : '' ?>> Active (available to add to cases)</label></div></div>
<button class="btn btn-primary" type="submit">Save service</button> <a class="btn btn-outline" href="index.php">Cancel</a></form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
