<?php
require_once __DIR__ . '/includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && current_user()) {
    csrf_check();
    audit('logout', 'staff', current_user()['staff_id']);
    destroy_session();
    session_start();
    flash_set('success', 'You have been logged out.');
}
redirect('login.php');
