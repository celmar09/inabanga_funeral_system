<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$d = ['case_id' => gv('case_id'), 'document_type' => 'Death Certificate', 'reference_no' => '', 'status' => 'Pending', 'date_submitted' => '', 'remarks' => ''];
if ($id) {
    $row = q_one('SELECT d.*, c.branch_id FROM case_documents d JOIN funeral_cases c ON c.case_id=d.case_id WHERE d.document_id = ?', [$id]);
    if (!$row) not_found('Document'); assert_case_access($row);
    foreach ($d as $k => $_) $d[$k] = (string)($row[$k] ?? '');
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($d as $k => $_) if (!($id && $k === 'case_id')) $d[$k] = pv($k);
    $case = q_one('SELECT case_id, case_number, branch_id FROM funeral_cases WHERE case_id = ?', [(int)$d['case_id']]);
    if (!$case) $errors['case_id'] = 'Select a valid funeral case.'; else assert_case_access($case);
    if ($d['document_type'] === '' || mb_strlen($d['document_type']) > 80) $errors['document_type'] = 'Document type is required.';
    if (!in_array($d['status'], DOC_STATUSES, true)) $errors['status'] = 'Select a valid status.';
    if ($d['date_submitted'] !== '' && !valid_date($d['date_submitted'])) $errors['date_submitted'] = 'Invalid date.';
    if (mb_strlen($d['reference_no']) > 80) $errors['reference_no'] = 'Maximum 80 characters.';
    if (mb_strlen($d['remarks']) > 255) $errors['remarks'] = 'Maximum 255 characters.';
    if (!$errors) {
        $v = [$d['document_type'], nul($d['reference_no']), $d['status'], nul($d['date_submitted']), nul($d['remarks']), current_user()['staff_id']];
        if ($id) { q_run('UPDATE case_documents SET document_type=?, reference_no=?, status=?, date_submitted=?, remarks=?, updated_by=? WHERE document_id=?', array_merge($v, [$id])); audit('document_update', 'document', $id, $case['case_number'] . ': ' . $d['document_type'] . ' -> ' . $d['status']); }
        else { q_run('INSERT INTO case_documents (document_type, reference_no, status, date_submitted, remarks, updated_by, case_id) VALUES (?,?,?,?,?,?,?)', array_merge($v, [$case['case_id']])); $id = (int)db()->lastInsertId(); audit('document_create', 'document', $id, $case['case_number'] . ': ' . $d['document_type']); }
        flash_set('success', 'Document saved.'); redirect('cases/view.php?id=' . $case['case_id']);
    }
}
$cases = []; $cs = branch_scope();
foreach (q_all('SELECT c.case_id, c.case_number, dp.full_name FROM funeral_cases c JOIN deceased_persons dp ON dp.deceased_id=c.deceased_id' . ($cs ? ' WHERE c.branch_id = ?' : '') . ' ORDER BY c.case_id DESC LIMIT 500', $cs ? [$cs] : []) as $r) $cases[$r['case_id']] = $r['case_number'] . ' — ' . $r['full_name'];
$pageTitle = $id ? 'Update Document' : 'Add Document';
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><form method="post" data-validate novalidate><?= csrf_field() ?><div class="form-grid">
<?php if ($id) { echo '<input type="hidden" name="case_id" value="' . e($d['case_id']) . '"><div class="form-group"><label>Funeral case</label><input value="' . e($cases[$d['case_id']] ?? $d['case_id']) . '" disabled></div>'; }
else field('Funeral case', 'case_id', $d['case_id'], ['type' => 'select', 'options' => $cases, 'blank' => '— Select case —', 'required' => 1]);
field('Document type', 'document_type', $d['document_type'], ['type' => 'select', 'options' => opts(DOC_TYPES), 'required' => 1]);
field('Status', 'status', $d['status'], ['type' => 'select', 'options' => opts(DOC_STATUSES), 'required' => 1, 'help' => 'Only mark Approved when the issuing office has actually approved it.']);
field('Reference number (if available)', 'reference_no', $d['reference_no'], ['maxlength' => 80]);
field('Date submitted', 'date_submitted', $d['date_submitted'], ['type' => 'date']);
field('Remarks', 'remarks', $d['remarks'], ['maxlength' => 255, 'class' => 'full']); ?></div>
<button class="btn btn-primary" type="submit">Save document</button> <a class="btn btn-outline" href="index.php">Cancel</a></form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
