<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Funeral Cases';
require __DIR__ . '/../includes/case_list.php';
