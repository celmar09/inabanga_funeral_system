<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$id = (int)gv('id');
$case = case_summary($id) ?: null;
if (!$case) not_found('Funeral case');
assert_case_access($case);
$closed = in_array($case['status'], ['Completed', 'Cancelled'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = pv('action');
    if ($action === 'add_service') {
        if ($closed) { flash_set('error', 'Services cannot be added to a completed or cancelled case.'); }
        else {
            $svc = q_one('SELECT * FROM funeral_services WHERE service_id = ? AND is_active = 1', [(int)pv('service_id')]);
            $qty = pv('quantity', '1'); $priceIn = pv('agreed_price'); $rem = pv('remarks');
            $price = $priceIn === '' ? ($svc['standard_price'] ?? null) : parse_money($priceIn);
            if (!$svc) flash_set('error', 'Select a valid active service.');
            elseif (!ctype_digit($qty) || (int)$qty < 1 || (int)$qty > 99) flash_set('error', 'Quantity must be a whole number from 1 to 99.');
            elseif ($price === null) flash_set('error', 'Enter a valid agreed price.');
            elseif (mb_strlen($rem) > 255) flash_set('error', 'Remarks are too long.');
            else {
                q_run('INSERT INTO case_services (case_id, service_id, quantity, agreed_price, remarks, added_by) VALUES (?,?,?,?,?,?)', [$id, $svc['service_id'], (int)$qty, $price, nul($rem), current_user()['staff_id']]);
                audit('case_service_add', 'case', $id, $case['case_number'] . ': ' . $svc['service_name'] . ' x' . (int)$qty . ' @ ' . $price);
                flash_set('success', 'Service added to the case.');
            }
        }
    } elseif ($action === 'remove_service') {
        if (!is_admin()) forbid('Only administrators can remove services from a case.');
        $cs = q_one('SELECT cs.*, s.service_name FROM case_services cs JOIN funeral_services s ON s.service_id=cs.service_id WHERE cs.case_service_id = ? AND cs.case_id = ?', [(int)pv('case_service_id'), $id]);
        if ($cs) {
            q_run('DELETE FROM case_services WHERE case_service_id = ?', [$cs['case_service_id']]);
            audit('case_service_remove', 'case', $id, $case['case_number'] . ': removed ' . $cs['service_name'] . ' x' . $cs['quantity'] . ' @ ' . $cs['agreed_price']);
            flash_set('success', 'Service removed.');
        }
    }
    redirect('cases/view.php?id=' . $id);
}

$pageTitle = 'Case ' . $case['case_number'];
$services = q_all('SELECT cs.*, s.service_name FROM case_services cs JOIN funeral_services s ON s.service_id=cs.service_id WHERE cs.case_id = ? ORDER BY cs.added_at', [$id]);
$allSvc = q_all('SELECT service_id, service_name, standard_price FROM funeral_services WHERE is_active = 1 ORDER BY service_name');
$svcOpts = []; $svcPrice = []; foreach ($allSvc as $s) { $svcOpts[$s['service_id']] = $s['service_name'] . ' — ' . money($s['standard_price']); $svcPrice[$s['service_id']] = $s['standard_price']; }
$docs = q_all('SELECT * FROM case_documents WHERE case_id = ? ORDER BY document_id', [$id]);
$pays = q_all('SELECT p.*, s.full_name received_name FROM payments p JOIN staff s ON s.staff_id=p.received_by WHERE p.case_id = ? ORDER BY p.payment_date DESC, p.payment_id DESC', [$id]);
$logs = q_all("SELECT a.*, s.full_name FROM audit_logs a LEFT JOIN staff s ON s.staff_id=a.staff_id WHERE a.entity='case' AND a.entity_id = ? ORDER BY a.log_id DESC LIMIT 10", [$id]);
require __DIR__ . '/../includes/header.php';
?>
<div class="actions"><a class="btn" href="edit.php?id=<?= $id ?>">Edit case</a>
<?php if ($case['status'] !== 'Cancelled'): ?><a class="btn btn-primary" href="../payments/create.php?case_id=<?= $id ?>">+ Record payment</a><?php endif; ?>
<a class="btn btn-outline" href="../documents/create.php?case_id=<?= $id ?>">+ Add document</a><a class="btn btn-outline" href="../payments/history.php?case_id=<?= $id ?>">Payment history</a><button class="btn btn-outline" type="button" data-print>Print</button></div>

<div class="card"><div class="card-head"><h2><?= e($case['case_number']) ?></h2><div><?= badge($case['status']) ?> <?= badge($case['payment_status']) ?></div></div>
<dl class="dl"><dt>Branch</dt><dd><?= e($case['branch_name']) ?></dd>
<dt>Client</dt><dd><a href="../clients/view.php?id=<?= (int)$case['client_id'] ?>"><?= e($case['client_name']) ?></a> (<?= e($case['contact_number']) ?>)</dd>
<dt>Deceased</dt><dd><a href="../deceased/view.php?id=<?= (int)$case['deceased_id'] ?>"><?= e($case['deceased_name']) ?></a></dd>
<dt>Package</dt><dd><?= $case['package_name'] ? e($case['package_name']) . ' — agreed ' . e(money($case['package_price'])) : 'No package (agreed ' . e(money($case['package_price'])) . ')' ?></dd>
<dt>Assigned staff</dt><dd><?= e($case['staff_name'] ?: '—') ?></dd><dt>Inquiry date</dt><dd><?= e(fmt_date($case['inquiry_date'])) ?></dd>
<dt>Pickup location</dt><dd><?= e($case['pickup_location'] ?: '—') ?></dd><dt>Wake location</dt><dd><?= e($case['wake_location'] ?: '—') ?></dd>
<dt>Burial location</dt><dd><?= e($case['burial_location'] ?: '—') ?></dd><dt>Wake start date</dt><dd><?= e(fmt_date($case['wake_start_date'])) ?></dd>
<dt>Burial date</dt><dd><?= e(fmt_date($case['burial_date'])) ?></dd><dt>Notes</dt><dd><?= nl2br(e($case['notes'] ?: '—')) ?></dd>
<dt>Created / updated</dt><dd><?= e(fmt_dt($case['created_at'])) ?> / <?= e(fmt_dt($case['updated_at'])) ?></dd></dl></div>

<div class="summary"><div><span>Package (agreed)</span><strong><?= e(money($case['package_price'])) ?></strong></div><div><span>Additional services</span><strong><?= e(money($case['services_total'])) ?></strong></div>
<div><span>Total agreed cost</span><strong><?= e(money($case['total_cost'])) ?></strong></div><div><span>Total paid</span><strong><?= e(money($case['total_paid'])) ?></strong></div><div><span>Remaining balance</span><strong><?= e(money($case['balance'])) ?></strong></div></div>

<div class="card"><h2>Services</h2>
<?php if (!$services): ?><p class="empty">No additional services added.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Service</th><th class="num">Qty</th><th class="num">Agreed price</th><th class="num">Subtotal</th><th>Remarks</th><th></th></tr></thead><tbody>
<?php foreach ($services as $s): ?><tr><td><?= e($s['service_name']) ?></td><td class="num"><?= (int)$s['quantity'] ?></td><td class="num"><?= e(money($s['agreed_price'])) ?></td><td class="num"><?= e(money($s['quantity'] * $s['agreed_price'])) ?></td><td><?= e($s['remarks']) ?></td>
<td><?php if (is_admin()): ?><form method="post" class="inline" data-confirm="Remove this service from the case? This changes the case total."><?= csrf_field() ?><input type="hidden" name="action" value="remove_service"><input type="hidden" name="case_service_id" value="<?= (int)$s['case_service_id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Remove</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody><tfoot><tr><td colspan="3">Services total</td><td class="num"><?= e(money($case['services_total'])) ?></td><td colspan="2"></td></tr></tfoot></table></div><?php endif; ?>
<?php if (!$closed): ?><form method="post" class="no-print" data-validate novalidate><?= csrf_field() ?><input type="hidden" name="action" value="add_service"><h3>Add a service</h3><div class="form-grid">
<?php field('Service', 'service_id', '', ['type' => 'select', 'options' => $svcOpts, 'data' => $svcPrice, 'blank' => '— Select service —', 'required' => 1, 'attrs' => 'data-price-target="f_agreed_price"']);
field('Quantity', 'quantity', '1', ['type' => 'number', 'attrs' => 'min="1" max="99"', 'required' => 1]);
field('Agreed price (PHP)', 'agreed_price', '', ['attrs' => 'inputmode="decimal" data-money', 'help' => 'Pre-filled with the standard price; stored on this case.']);
field('Remarks', 'remarks', '', ['maxlength' => 255]); ?></div><button class="btn" type="submit">Add service</button></form>
<?php else: ?><p class="muted">Services can no longer be added because this case is <?= e(strtolower($case['status'])) ?>.</p><?php endif; ?></div>

<div class="card"><div class="card-head"><h2>Documents &amp; permits</h2><a href="../documents/create.php?case_id=<?= $id ?>">+ Add</a></div>
<?php if (!$docs): ?><p class="empty">No documents tracked yet.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Document</th><th>Reference no.</th><th>Status</th><th>Submitted</th><th>Remarks</th><th></th></tr></thead><tbody>
<?php foreach ($docs as $d): ?><tr><td><?= e($d['document_type']) ?></td><td><?= e($d['reference_no'] ?: '—') ?></td><td><?= badge($d['status']) ?></td><td><?= e(fmt_date($d['date_submitted'])) ?></td><td><?= e($d['remarks']) ?></td><td><a href="../documents/edit.php?id=<?= (int)$d['document_id'] ?>">Update</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<div class="card"><div class="card-head"><h2>Payments</h2><a href="../payments/history.php?case_id=<?= $id ?>">Full history</a></div>
<?php if (!$pays): ?><p class="empty">No payments recorded.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Date</th><th>Type</th><th>Method</th><th class="num">Amount</th><th>Received by</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($pays as $p): ?><tr><td><?= e(fmt_date($p['payment_date'])) ?></td><td><?= e($p['payment_type']) ?></td><td><?= e($p['payment_method']) ?></td><td class="num"><?= e(money($p['amount'])) ?></td><td><?= e($p['received_name']) ?></td><td><?= badge($p['status']) ?></td><td><a href="../payments/receipt.php?id=<?= (int)$p['payment_id'] ?>">Receipt</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php if ($logs): ?><div class="card no-print"><h2>Recent changes</h2><div class="table-wrap"><table><thead><tr><th>When</th><th>By</th><th>Action</th><th>Details</th></tr></thead><tbody>
<?php foreach ($logs as $l): ?><tr><td><?= e(fmt_dt($l['created_at'])) ?></td><td><?= e($l['full_name'] ?: '—') ?></td><td><?= e($l['action']) ?></td><td><?= e($l['details']) ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
