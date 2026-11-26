<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$u = current_user();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="layout">
<?php if ($u) require __DIR__ . '/sidebar.php'; ?>
<div class="main-wrap">
<header class="topbar">
  <button class="menu-toggle" type="button" aria-label="Toggle menu" data-menu-toggle>&#9776;</button>
  <div class="topbar-title"><?= e($pageTitle) ?></div>
  <?php if ($u): ?>
  <div class="topbar-user">
    <span><?= e($u['full_name']) ?> <small>(<?= e(ucfirst($u['role'])) ?>)</small></span>
    <a class="btn btn-sm btn-outline" href="<?= e(url('staff/profile.php')) ?>">My Profile</a>
    <form method="post" action="<?= e(url('logout.php')) ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Log out</button></form>
  </div>
  <?php endif; ?>
</header>
<main class="content">
<?php flash_render(); ?>
