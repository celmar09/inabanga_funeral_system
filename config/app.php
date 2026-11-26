<?php
// Application-wide settings
define('APP_NAME', 'Inabanga Funeral Homes');
define('APP_SUBTITLE', 'Centralized Service and Transaction Management System');
define('APP_TIMEZONE', 'Asia/Manila');
define('SESSION_TIMEOUT', 3600); // seconds of inactivity before auto-logout
define('PER_PAGE', 15);
date_default_timezone_set(APP_TIMEZONE);

// Auto-detect the URL path of this project (e.g. /inabanga-funeral-system)
$__root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
$__doc  = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'])) : '';
$__base = ($__doc !== '' && strpos($__root, $__doc) === 0) ? substr($__root, strlen($__doc)) : '/inabanga-funeral-system';
define('BASE_URL', rtrim(implode('/', array_map('rawurlencode', explode('/', $__base))), '/'));
unset($__root, $__doc, $__base);

const CASE_STATUSES = ['Inquiry', 'Pending', 'Ongoing', 'Completed', 'Cancelled'];
const DOC_STATUSES  = ['Pending', 'Processing', 'Submitted', 'Approved', 'Not Required'];
const DOC_TYPES     = ['Death Certificate', 'Burial Permit', 'Church Schedule', 'Other'];
const PAY_METHODS   = ['Cash', 'GCash', 'Bank Transfer', 'Other'];
const PAY_TYPES     = ['Down Payment', 'Installment', 'Full Payment', 'Other'];
const PAY_STATUSES  = ['Unpaid', 'Partially Paid', 'Fully Paid', 'Overpaid'];
