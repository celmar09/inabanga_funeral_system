<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('IFHSESSID');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/flash.php';

function current_user(): ?array { return $_SESSION['user'] ?? null; }
function is_admin(): bool { return (current_user()['role'] ?? '') === 'admin'; }

function destroy_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Every protected page calls this first. Re-checks the account in the database on each request. */
function require_login(bool $allowForcedChange = false): void
{
    $u = current_user();
    if (!$u) redirect('login.php');
    if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) {
        destroy_session();
        session_start();
        flash_set('warning', 'Your session expired. Please log in again.');
        redirect('login.php');
    }
    $_SESSION['last_activity'] = time();
    $row = q_one('SELECT staff_id, full_name, username, role, branch_id, is_active, must_change_password FROM staff WHERE staff_id = ?', [$u['staff_id']]);
    if (!$row || !$row['is_active']) {
        destroy_session();
        session_start();
        flash_set('error', 'Your account is not active.');
        redirect('login.php');
    }
    $_SESSION['user'] = $row;
    if ($row['must_change_password'] && !$allowForcedChange) {
        flash_set('warning', 'You must change your password before continuing.');
        redirect('staff/profile.php?force=1');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) forbid('This page is restricted to administrators.');
}

/** Branch id staff are locked to, or null when the user may see all branches. */
function branch_scope(): ?int
{
    $u = current_user();
    if (!$u || $u['role'] === 'admin') return null;
    return $u['branch_id'] ? (int)$u['branch_id'] : null;
}

/** Branch filter value to apply: locked branch for scoped staff, otherwise ?branch= (0 = all). */
function effective_branch(): int
{
    $s = branch_scope();
    return $s !== null ? $s : (int)gv('branch', '0');
}

function assert_case_access(array $case): void
{
    $s = branch_scope();
    if ($s !== null && (int)$case['branch_id'] !== $s) forbid('This case belongs to another branch.');
}

function forbid(string $msg = 'Access denied.'): never
{
    http_response_code(403);
    $pageTitle = 'Access denied';
    require __DIR__ . '/header.php';
    echo '<div class="card"><h2>Access denied</h2><p>' . e($msg) . '</p><a class="btn" href="' . e(url('dashboard.php')) . '">Back to dashboard</a></div>';
    require __DIR__ . '/footer.php';
    exit;
}

function not_found(string $what = 'Record'): never
{
    http_response_code(404);
    $pageTitle = 'Not found';
    require __DIR__ . '/header.php';
    echo '<div class="card"><h2>' . e($what) . ' not found</h2><p>The requested record does not exist or was removed.</p><a class="btn" href="' . e(url('dashboard.php')) . '">Back to dashboard</a></div>';
    require __DIR__ . '/footer.php';
    exit;
}
