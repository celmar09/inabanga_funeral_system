<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$c = ['full_name' => '', 'relationship' => '', 'contact_number' => '', 'address' => ''];
if ($id) { $c = q_one('SELECT * FROM clients WHERE client_id = ?', [$id]) ?: null; if (!$c) not_found('Client'); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['full_name', 'relationship', 'contact_number', 'address'] as $k) $c[$k] = pv($k);
    if ($c['full_name'] === '' || mb_strlen($c['full_name']) > 150) $errors['full_name'] = 'Full name is required (max 150 characters).';
    if ($c['relationship'] === '' || mb_strlen($c['relationship']) > 80) $errors['relationship'] = 'Relationship to the deceased is required.';
    if (!preg_match('/^[0-9+()\-\s]{7,30}$/', $c['contact_number'])) $errors['contact_number'] = 'Enter a valid contact number (digits, +, -, spaces; 7-30 characters).';
    if ($c['address'] === '' || mb_strlen($c['address']) > 255) $errors['address'] = 'Address is required (max 255 characters).';
    if (!$errors) {
        if ($id) {
            q_run('UPDATE clients SET full_name=?, relationship=?, contact_number=?, address=? WHERE client_id=?', [$c['full_name'], $c['relationship'], $c['contact_number'], $c['address'], $id]);
            audit('client_update', 'client', $id, $c['full_name']);
            flash_set('success', 'Client updated.');
        } else {
            q_run('INSERT INTO clients (full_name, relationship, contact_number, address, created_by) VALUES (?,?,?,?,?)', [$c['full_name'], $c['relationship'], $c['contact_number'], $c['address'], current_user()['staff_id']]);
            $id = (int)db()->lastInsertId();
            audit('client_create', 'client', $id, $c['full_name']);
            flash_set('success', 'Client registered.');
        }
        redirect('clients/view.php?id=' . $id);
    }
}
$pageTitle = $id ? 'Edit Client' : 'Register Client';
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><form method="post" data-validate novalidate><?= csrf_field() ?><div class="form-grid">
<?php field('Full name', 'full_name', $c['full_name'], ['required' => 1, 'maxlength' => 150]);
field('Relationship to the deceased', 'relationship', $c['relationship'], ['required' => 1, 'maxlength' => 80, 'help' => 'e.g. Son, Daughter, Spouse, Sibling']);
field('Contact number', 'contact_number', $c['contact_number'], ['required' => 1, 'maxlength' => 30]);
field('Address', 'address', $c['address'], ['required' => 1, 'maxlength' => 255]); ?>
</div><button class="btn btn-primary" type="submit"><?= $id ? 'Save changes' : 'Register client' ?></button> <a class="btn btn-outline" href="<?= $id ? 'view.php?id=' . (int)$id : 'index.php' ?>">Cancel</a></form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
