<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$d = ['client_id' => gv('client_id'), 'full_name' => '', 'date_of_birth' => '', 'date_of_death' => '', 'place_of_death' => '', 'cause_of_death' => '', 'death_certificate_no' => ''];
if ($id) { $row = q_one('SELECT * FROM deceased_persons WHERE deceased_id = ?', [$id]); if (!$row) not_found('Deceased record'); foreach ($d as $k => $_) $d[$k] = (string)($row[$k] ?? ''); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($d as $k => $_) $d[$k] = pv($k);
    if (!q_one('SELECT 1 FROM clients WHERE client_id = ?', [(int)$d['client_id']])) $errors['client_id'] = 'Select a valid client.';
    if ($d['full_name'] === '' || mb_strlen($d['full_name']) > 150) $errors['full_name'] = 'Full name is required (max 150 characters).';
    if (!valid_date($d['date_of_death'])) $errors['date_of_death'] = 'A valid date of death is required.';
    elseif ($d['date_of_death'] > date('Y-m-d')) $errors['date_of_death'] = 'Date of death cannot be in the future.';
    if ($d['date_of_birth'] !== '') {
        if (!valid_date($d['date_of_birth'])) $errors['date_of_birth'] = 'Invalid date of birth.';
        elseif (!isset($errors['date_of_death']) && $d['date_of_birth'] > $d['date_of_death']) $errors['date_of_birth'] = 'Date of birth must be before the date of death.';
    }
    if (mb_strlen($d['place_of_death']) > 200) $errors['place_of_death'] = 'Maximum 200 characters.';
    if (mb_strlen($d['cause_of_death']) > 255) $errors['cause_of_death'] = 'Maximum 255 characters.';
    if (mb_strlen($d['death_certificate_no']) > 60) $errors['death_certificate_no'] = 'Maximum 60 characters.';
    if (!$errors) {
        $vals = [(int)$d['client_id'], $d['full_name'], nul($d['date_of_birth']), $d['date_of_death'], nul($d['place_of_death']), nul($d['cause_of_death']), nul($d['death_certificate_no'])];
        if ($id) {
            q_run('UPDATE deceased_persons SET client_id=?, full_name=?, date_of_birth=?, date_of_death=?, place_of_death=?, cause_of_death=?, death_certificate_no=? WHERE deceased_id=?', array_merge($vals, [$id]));
            audit('deceased_update', 'deceased', $id, $d['full_name']); flash_set('success', 'Deceased record updated.');
        } else {
            q_run('INSERT INTO deceased_persons (client_id, full_name, date_of_birth, date_of_death, place_of_death, cause_of_death, death_certificate_no, created_by) VALUES (?,?,?,?,?,?,?,?)', array_merge($vals, [current_user()['staff_id']]));
            $id = (int)db()->lastInsertId(); audit('deceased_create', 'deceased', $id, $d['full_name']); flash_set('success', 'Deceased record created.');
        }
        redirect('deceased/view.php?id=' . $id);
    }
}
$clients = []; foreach (q_all('SELECT client_id, full_name, contact_number FROM clients ORDER BY full_name') as $c) $clients[$c['client_id']] = $c['full_name'] . ' — ' . $c['contact_number'];
$pageTitle = $id ? 'Edit Deceased Record' : 'Add Deceased Record';
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><form method="post" data-validate novalidate><?= csrf_field() ?><div class="form-grid">
<?php field('Client / family representative', 'client_id', $d['client_id'], ['type' => 'select', 'options' => $clients, 'blank' => '— Select client —', 'required' => 1, 'class' => 'full']);
field('Full name of the deceased', 'full_name', $d['full_name'], ['required' => 1, 'maxlength' => 150]);
field('Date of death', 'date_of_death', $d['date_of_death'], ['type' => 'date', 'required' => 1, 'attrs' => 'max="' . date('Y-m-d') . '"']);
field('Date of birth (if available)', 'date_of_birth', $d['date_of_birth'], ['type' => 'date']);
field('Place of death (if available)', 'place_of_death', $d['place_of_death'], ['maxlength' => 200]);
field('Death certificate no. (if available)', 'death_certificate_no', $d['death_certificate_no'], ['maxlength' => 60]);
field('Cause of death (only if lawfully provided and necessary)', 'cause_of_death', $d['cause_of_death'], ['maxlength' => 255, 'class' => 'full']); ?>
</div><button class="btn btn-primary" type="submit">Save record</button> <a class="btn btn-outline" href="<?= $id ? 'view.php?id=' . (int)$id : 'index.php' ?>">Cancel</a></form>
<?php if (!$clients): ?><p class="alert alert-warning">No clients exist yet. <a href="../clients/create.php">Register a client first.</a></p><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
