<?php
// Fallbacks so the app still works if the mbstring extension is disabled
if (!function_exists('mb_strlen')) { function mb_strlen($s, $enc = null) { return preg_match_all('/./us', (string)$s); } }
if (!function_exists('mb_substr')) { function mb_substr($s, $start, $len = null, $enc = null) { $a = preg_split('//u', (string)$s, -1, PREG_SPLIT_NO_EMPTY) ?: []; return implode('', array_slice($a, $start, $len)); } }

// ---------- output / request helpers ----------
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }
function money($v): string { return '₱' . number_format((float)$v, 2); }
function fmt_date(?string $d): string { return ($d && $d !== '0000-00-00') ? date('M d, Y', strtotime($d)) : '—'; }
function fmt_dt(?string $d): string { return $d ? date('M d, Y h:i A', strtotime($d)) : '—'; }
function pv(string $k, string $default = ''): string { return isset($_POST[$k]) && !is_array($_POST[$k]) ? trim((string)$_POST[$k]) : $default; }
function gv(string $k, string $default = ''): string { return isset($_GET[$k]) && !is_array($_GET[$k]) ? trim((string)$_GET[$k]) : $default; }
function valid_date(?string $d): bool
{
    if ($d === null || $d === '') return false;
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
function nul(string $v): ?string { return $v === '' ? null : $v; }
/** Validates a money amount (max 2 decimals) and returns it normalized, or null when invalid. */
function parse_money(string $v): ?string
{
    $v = str_replace(',', '', trim($v));
    if (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $v)) return null;
    return number_format((float)$v, 2, '.', '');
}
function badge(string $t): string
{
    $cls = strtolower(preg_replace('/[^A-Za-z]+/', '-', $t));
    return '<span class="badge badge-' . e($cls) . '">' . e($t) . '</span>';
}

// ---------- database helpers (always prepared statements) ----------
function q_all(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function q_one(string $sql, array $p = []): ?array { $s = db()->prepare($sql); $s->execute($p); $r = $s->fetch(); return $r ?: null; }
function q_val(string $sql, array $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s->fetchColumn(); }
function q_run(string $sql, array $p = []): int { $s = db()->prepare($sql); $s->execute($p); return $s->rowCount(); }

function audit(string $action, string $entity, $entityId, string $details = ''): void
{
    $u = current_user();
    q_run('INSERT INTO audit_logs (staff_id, action, entity, entity_id, details, ip_address) VALUES (?,?,?,?,?,?)',
        [$u['staff_id'] ?? null, $action, $entity, $entityId, mb_substr($details, 0, 1000), $_SERVER['REMOTE_ADDR'] ?? null]);
}

function all_branches(): array { return q_all('SELECT * FROM branches WHERE is_active = 1 ORDER BY branch_id'); }
function all_staff(): array { return q_all('SELECT staff_id, full_name, username FROM staff WHERE is_active = 1 ORDER BY full_name'); }

function case_summary(int $id): ?array
{
    return q_one('SELECT c.*, b.branch_name, cl.full_name AS client_name, cl.contact_number, d.full_name AS deceased_name,
                  v.services_total, v.total_cost, v.total_paid, v.balance, v.payment_status,
                  s.full_name AS staff_name, p.package_name
           FROM funeral_cases c
           JOIN branches b ON b.branch_id = c.branch_id
           JOIN clients cl ON cl.client_id = c.client_id
           JOIN deceased_persons d ON d.deceased_id = c.deceased_id
           JOIN v_payment_summary v ON v.case_id = c.case_id
           LEFT JOIN staff s ON s.staff_id = c.assigned_staff_id
           LEFT JOIN funeral_packages p ON p.package_id = c.package_id
           WHERE c.case_id = ?', [$id]);
}

/** Must be called inside a transaction. Row lock on case_counters makes numbers unique. */
function next_case_number(): string
{
    $y = (int)date('Y');
    q_run('INSERT IGNORE INTO case_counters (counter_year, last_number) VALUES (?, 0)', [$y]);
    q_run('UPDATE case_counters SET last_number = last_number + 1 WHERE counter_year = ?', [$y]);
    $n = (int)q_val('SELECT last_number FROM case_counters WHERE counter_year = ?', [$y]);
    return sprintf('IFH-%d-%04d', $y, $n);
}

function paginate(string $countSql, string $sql, array $params, int $perPage = PER_PAGE): array
{
    $total = (int)q_val($countSql, $params);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, (int)gv('page', '1')), $pages);
    $off = ($page - 1) * $perPage;
    $rows = q_all($sql . ' LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$off, $params);
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}
function pager(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $link = function (int $n, string $label, bool $active = false, bool $disabled = false) {
        if ($disabled) return '<span class="disabled">' . $label . '</span>';
        $q = $_GET; $q['page'] = $n;
        return '<a class="' . ($active ? 'active' : '') . '" href="?' . e(http_build_query($q)) . '">' . $label . '</a>';
    };
    $h = '<nav class="pager" aria-label="Pagination">' . $link($p['page'] - 1, '&laquo; Prev', false, $p['page'] <= 1);
    for ($i = 1; $i <= $p['pages']; $i++) {
        if ($i == 1 || $i == $p['pages'] || abs($i - $p['page']) <= 2) $h .= $link($i, (string)$i, $i == $p['page']);
        elseif (abs($i - $p['page']) == 3) $h .= '<span class="disabled">…</span>';
    }
    return $h . $link($p['page'] + 1, 'Next &raquo;', false, $p['page'] >= $p['pages']) . '</nav>';
}

// ---------- form helpers ----------
/** Renders a labelled field. Options: type, required, maxlength, options (value=>label), blank, data (value=>price), help, attrs, class */
function field(string $label, string $name, $value = '', array $o = []): void
{
    global $errors;
    $type = $o['type'] ?? 'text'; $req = !empty($o['required']); $err = $errors[$name] ?? '';
    $id = 'f_' . $name; $attrs = $o['attrs'] ?? '';
    echo '<div class="form-group' . ($err ? ' has-error' : '') . (isset($o['class']) ? ' ' . e($o['class']) : '') . '">';
    echo '<label for="' . e($id) . '">' . e($label) . ($req ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>';
    if ($type === 'textarea') {
        echo '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="' . (int)($o['rows'] ?? 3) . '"' . ($req ? ' required' : '') . ' ' . $attrs . '>' . e($value) . '</textarea>';
    } elseif ($type === 'select') {
        echo '<select id="' . e($id) . '" name="' . e($name) . '"' . ($req ? ' required' : '') . ' ' . $attrs . '>';
        if (isset($o['blank'])) echo '<option value="">' . e($o['blank']) . '</option>';
        foreach ($o['options'] as $k => $lbl) {
            $d = isset($o['data'][$k]) ? ' data-price="' . e($o['data'][$k]) . '"' : '';
            echo '<option value="' . e($k) . '"' . $d . ((string)$k === (string)$value ? ' selected' : '') . '>' . e($lbl) . '</option>';
        }
        echo '</select>';
    } else {
        echo '<input type="' . e($type) . '" id="' . e($id) . '" name="' . e($name) . '" value="' . e($value) . '"'
            . (isset($o['maxlength']) ? ' maxlength="' . (int)$o['maxlength'] . '"' : '') . ($req ? ' required' : '') . ' ' . $attrs . '>';
    }
    if (!empty($o['help'])) echo '<small class="help">' . e($o['help']) . '</small>';
    if ($err) echo '<div class="err">' . e($err) . '</div>';
    echo '</div>';
}
function opts(array $list): array { return array_combine($list, $list); }

// ---------- CSV export ----------
function csv_output(string $filename, array $headers, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $clean = fn($c) => (is_string($c) && preg_match('/^[=+\-@\t\r]/', $c)) ? "'" . $c : $c;
    fputcsv($out, $headers);
    foreach ($rows as $r) fputcsv($out, array_map($clean, array_values($r)));
    fclose($out);
    exit;
}
