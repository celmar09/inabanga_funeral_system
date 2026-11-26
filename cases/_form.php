<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$keys = ['branch_id','client_id','deceased_id','package_id','package_price','assigned_staff_id','inquiry_date','pickup_location','wake_location','burial_location','wake_start_date','burial_date','status','notes'];
$c = array_fill_keys($keys, '');
$c['branch_id'] = (string)(branch_scope() ?: ''); $c['client_id'] = gv('client_id'); $c['deceased_id'] = gv('deceased_id');
$c['assigned_staff_id'] = (string)current_user()['staff_id']; $c['inquiry_date'] = date('Y-m-d'); $c['status'] = 'Inquiry';
$old = null;
if ($id) {
    $old = case_summary($id) ?: null; if (!$old) not_found('Funeral case');
    assert_case_access($old);
    if (!is_admin() && in_array($old['status'], ['Completed', 'Cancelled'], true)) forbid('Completed or cancelled cases can only be edited by an administrator.');
    foreach ($keys as $k) $c[$k] = (string)($old[$k] ?? '');
}
$errors = [];
$branches = []; foreach (all_branches() as $b) $branches[$b['branch_id']] = $b['branch_name'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($keys as $k) $c[$k] = pv($k);
    if (branch_scope() !== null) $c['branch_id'] = (string)branch_scope();
    if (!isset($branches[(int)$c['branch_id']])) $errors['branch_id'] = 'Select a valid branch.';
    if (!q_one('SELECT 1 FROM clients WHERE client_id = ?', [(int)$c['client_id']])) $errors['client_id'] = 'Select a valid client.';
    $dec = q_one('SELECT client_id FROM deceased_persons WHERE deceased_id = ?', [(int)$c['deceased_id']]);
    if (!$dec) $errors['deceased_id'] = 'Select a valid deceased person.';
    elseif (!isset($errors['client_id']) && (int)$dec['client_id'] !== (int)$c['client_id']) $errors['deceased_id'] = 'This deceased person is registered under a different client.';
    elseif (q_one('SELECT 1 FROM funeral_cases WHERE deceased_id = ? AND case_id <> ?', [(int)$c['deceased_id'], $id])) $errors['deceased_id'] = 'This deceased person already has a funeral case.';
    $pkg = null;
    if ($c['package_id'] !== '') {
        $pkg = q_one('SELECT * FROM funeral_packages WHERE package_id = ?', [(int)$c['package_id']]);
        if (!$pkg || (!$pkg['is_active'] && (int)($old['package_id'] ?? 0) !== (int)$pkg['package_id'])) $errors['package_id'] = 'Select an active package.';
    }
    $price = null;
    if ($c['package_price'] === '') $price = $pkg ? $pkg['price'] : '0.00';
    else { $price = parse_money($c['package_price']); if ($price === null) $errors['package_price'] = 'Enter a valid price (0.00 or more).'; }
    if ($c['assigned_staff_id'] !== '' && !q_one('SELECT 1 FROM staff WHERE staff_id = ? AND is_active = 1', [(int)$c['assigned_staff_id']])) $errors['assigned_staff_id'] = 'Select an active staff member.';
    if (!valid_date($c['inquiry_date'])) $errors['inquiry_date'] = 'A valid inquiry date is required.';
    foreach (['wake_start_date', 'burial_date'] as $k) if ($c[$k] !== '' && !valid_date($c[$k])) $errors[$k] = 'Invalid date.';
    if (!isset($errors['wake_start_date']) && !isset($errors['burial_date']) && $c['wake_start_date'] !== '' && $c['burial_date'] !== '' && $c['burial_date'] < $c['wake_start_date']) $errors['burial_date'] = 'Burial date cannot be before the wake start date.';
    if (!in_array($c['status'], CASE_STATUSES, true)) $errors['status'] = 'Select a valid status.';
    foreach (['pickup_location', 'wake_location', 'burial_location'] as $k) if (mb_strlen($c[$k]) > 255) $errors[$k] = 'Maximum 255 characters.';
    if (!$errors) {
        $vals = [(int)$c['branch_id'], (int)$c['client_id'], (int)$c['deceased_id'], $pkg ? (int)$pkg['package_id'] : null, $price, $c['assigned_staff_id'] !== '' ? (int)$c['assigned_staff_id'] : null,
                 $c['inquiry_date'], nul($c['pickup_location']), nul($c['wake_location']), nul($c['burial_location']), nul($c['wake_start_date']), nul($c['burial_date']), $c['status'], nul($c['notes'])];
        try {
            if ($id) {
                q_run('UPDATE funeral_cases SET branch_id=?, client_id=?, deceased_id=?, package_id=?, package_price=?, assigned_staff_id=?, inquiry_date=?, pickup_location=?, wake_location=?, burial_location=?, wake_start_date=?, burial_date=?, status=?, notes=? WHERE case_id=?', array_merge($vals, [$id]));
                $changed = [];
                foreach (['branch_id', 'client_id', 'deceased_id', 'package_id', 'package_price', 'assigned_staff_id', 'inquiry_date', 'pickup_location', 'wake_location', 'burial_location', 'wake_start_date', 'burial_date', 'notes'] as $k)
                    if ((string)($old[$k] ?? '') !== (string)($c[$k] ?? '') && !($k === 'package_price' && (float)$old[$k] === (float)$price)) $changed[] = $k;
                if ($old['status'] !== $c['status']) audit('case_status_change', 'case', $id, $old['case_number'] . ': ' . $old['status'] . ' -> ' . $c['status']);
                if ($changed) audit('case_update', 'case', $id, $old['case_number'] . ' changed: ' . implode(', ', $changed));
                flash_set('success', 'Case updated.');
            } else {
                db()->beginTransaction();
                $num = next_case_number();
                q_run('INSERT INTO funeral_cases (case_number, branch_id, client_id, deceased_id, package_id, package_price, assigned_staff_id, inquiry_date, pickup_location, wake_location, burial_location, wake_start_date, burial_date, status, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge([$num], $vals, [current_user()['staff_id']]));
                $id = (int)db()->lastInsertId();
                audit('case_create', 'case', $id, $num . ' status ' . $c['status']);
                db()->commit();
                flash_set('success', "Funeral case $num created.");
            }
            redirect('cases/view.php?id=' . $id);
        } catch (PDOException $ex) {
            if (db()->inTransaction()) db()->rollBack();
            if ($ex->getCode() === '23000') { $errors['deceased_id'] = 'This record conflicts with an existing case (duplicate case number or deceased). Please try again.'; $id = $old['case_id'] ?? 0; }
            else throw $ex;
        }
    }
}
$clients = []; foreach (q_all('SELECT client_id, full_name FROM clients ORDER BY full_name') as $r) $clients[$r['client_id']] = $r['full_name'];
$decs = []; foreach (q_all('SELECT d.deceased_id, d.full_name, cl.full_name client_name FROM deceased_persons d JOIN clients cl ON cl.client_id=d.client_id
       WHERE NOT EXISTS (SELECT 1 FROM funeral_cases f WHERE f.deceased_id=d.deceased_id) OR d.deceased_id = ? ORDER BY d.full_name', [(int)($old['deceased_id'] ?? 0)]) as $r) $decs[$r['deceased_id']] = $r['full_name'] . ' (client: ' . $r['client_name'] . ')';
$pk = []; $pkPrice = []; foreach (q_all('SELECT * FROM funeral_packages WHERE is_active = 1 OR package_id = ? ORDER BY package_name', [(int)($old['package_id'] ?? 0)]) as $r) { $pk[$r['package_id']] = $r['package_name'] . ' — ' . money($r['price']); $pkPrice[$r['package_id']] = $r['price']; }
$staff = []; foreach (all_staff() as $r) $staff[$r['staff_id']] = $r['full_name'];
$pageTitle = $id ? 'Edit Funeral Case' : 'New Funeral Case';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($id && $old): ?><p>Case number: <strong><?= e($old['case_number']) ?></strong></p><?php else: ?><p class="muted">A unique case number (e.g. IFH-<?= date('Y') ?>-0001) is generated automatically when you save.</p><?php endif; ?>
<div class="card"><form method="post" data-validate novalidate><?= csrf_field() ?><div class="form-grid">
<?php
if (branch_scope() === null) field('Branch', 'branch_id', $c['branch_id'], ['type' => 'select', 'options' => $branches, 'blank' => '— Select branch —', 'required' => 1]);
else { echo '<div class="form-group"><label>Branch</label><input value="' . e($branches[branch_scope()] ?? '') . '" disabled></div>'; }
field('Assigned staff', 'assigned_staff_id', $c['assigned_staff_id'], ['type' => 'select', 'options' => $staff, 'blank' => '— Unassigned —']);
field('Client / family representative', 'client_id', $c['client_id'], ['type' => 'select', 'options' => $clients, 'blank' => '— Select client —', 'required' => 1]);
field('Deceased person', 'deceased_id', $c['deceased_id'], ['type' => 'select', 'options' => $decs, 'blank' => '— Select deceased —', 'required' => 1, 'help' => 'Only records without a case are listed. Add the deceased record first if missing.']);
field('Funeral package', 'package_id', $c['package_id'], ['type' => 'select', 'options' => $pk, 'data' => $pkPrice, 'blank' => '— No package —', 'attrs' => 'data-price-target="f_package_price"']);
field('Agreed package price (PHP)', 'package_price', $c['package_price'], ['attrs' => 'inputmode="decimal" data-money', 'help' => 'Pre-filled from the package. This agreed price is preserved in the case even if the standard price changes later.']);
field('Inquiry date', 'inquiry_date', $c['inquiry_date'], ['type' => 'date', 'required' => 1]);
field('Arrangement status', 'status', $c['status'], ['type' => 'select', 'options' => opts(CASE_STATUSES), 'required' => 1]);
field('Pickup location', 'pickup_location', $c['pickup_location'], ['maxlength' => 255]);
field('Wake location', 'wake_location', $c['wake_location'], ['maxlength' => 255]);
field('Burial location', 'burial_location', $c['burial_location'], ['maxlength' => 255]);
field('Wake start date', 'wake_start_date', $c['wake_start_date'], ['type' => 'date']);
field('Burial date', 'burial_date', $c['burial_date'], ['type' => 'date']);
field('Notes', 'notes', $c['notes'], ['type' => 'textarea', 'class' => 'full', 'rows' => 3]);
?></div>
<p class="muted">Additional services are added from the case profile after saving.</p>
<button class="btn btn-primary" type="submit">Save case</button> <a class="btn btn-outline" href="<?= $id ? 'view.php?id=' . (int)$id : 'index.php' ?>">Cancel</a></form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
