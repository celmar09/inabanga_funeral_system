<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$id = (int)gv('id');
$d = q_one('SELECT d.*, c.full_name client_name, c.client_id FROM deceased_persons d JOIN clients c ON c.client_id=d.client_id WHERE d.deceased_id = ?', [$id]);
if (!$d) not_found('Deceased record');
$case = q_one('SELECT case_id, case_number, status, branch_id FROM funeral_cases WHERE deceased_id = ?', [$id]);
if ($case && branch_scope() !== null && (int)$case['branch_id'] !== branch_scope()) $case = null;
$pageTitle = 'Deceased Record';
require __DIR__ . '/../includes/header.php';
?>
<div class="actions"><a class="btn" href="edit.php?id=<?= $id ?>">Edit record</a>
<?php if (!$case): ?><a class="btn btn-primary" href="../cases/create.php?client_id=<?= (int)$d['client_id'] ?>&amp;deceased_id=<?= $id ?>">+ Create funeral case</a><?php endif; ?></div>
<div class="card"><h2><?= e($d['full_name']) ?></h2><dl class="dl">
<dt>Date of birth</dt><dd><?= e(fmt_date($d['date_of_birth'])) ?></dd><dt>Date of death</dt><dd><?= e(fmt_date($d['date_of_death'])) ?></dd>
<dt>Place of death</dt><dd><?= e($d['place_of_death'] ?: '—') ?></dd><dt>Cause of death</dt><dd><?= e($d['cause_of_death'] ?: '—') ?></dd>
<dt>Death certificate no.</dt><dd><?= e($d['death_certificate_no'] ?: '—') ?></dd>
<dt>Client</dt><dd><a href="../clients/view.php?id=<?= (int)$d['client_id'] ?>"><?= e($d['client_name']) ?></a></dd>
<dt>Funeral case</dt><dd><?= $case ? '<a href="../cases/view.php?id=' . (int)$case['case_id'] . '">' . e($case['case_number']) . '</a> ' . badge($case['status']) : 'No case yet' ?></dd></dl></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
