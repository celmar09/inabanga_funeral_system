<?php
// Sidebar navigation. Active link is detected from the current script path.
$__path = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$__nav = [
    ['Dashboard',            'dashboard.php',            false],
    ['Funeral Cases',        'cases/index.php',          false],
    ['Transactions',         'transactions.php',         false],
    ['Payments',             'payments/index.php',       false],
    ['Clients',              'clients/index.php',        false],
    ['Deceased Records',     'deceased/index.php',       false],
    ['Documents & Permits',  'documents/index.php',      false],
    ['Funeral Packages',     'packages/index.php',       false],
    ['Funeral Services',     'services/index.php',       false],
    ['Reports',              'reports/index.php',        false],
    ['Branches',             'branches/index.php',       false],
    ['Staff Accounts',       'staff/index.php',          true],
    ['Audit Log',            'audit/index.php',          true],
];
?>
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
  <div class="sidebar-brand"><span class="brand-mark">&#10013;</span>
    <div><strong><?= e(APP_NAME) ?></strong><small><?= e(APP_SUBTITLE) ?></small></div></div>
  <nav>
    <?php foreach ($__nav as [$label, $href, $adminOnly]):
        if ($adminOnly && !is_admin()) continue;
        $section = dirname($href) === '.' ? $href : dirname($href) . '/';
        $active = (strpos($__path, '/' . $section) !== false) && (dirname($href) !== '.' || substr($__path, -strlen($href)) === $href);
        // payments/history & receipt belong to Payments; transactions.php is its own item
    ?>
      <a href="<?= e(url($href)) ?>" class="<?= $active ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
</aside>
<?php unset($__path, $__nav); ?>
