<?php
declare(strict_types=1);
define('H360_API', true);
require __DIR__ . '/../includes/bootstrap.php';
require_login();

$from = (string) ($_GET['from'] ?? '');
$to   = (string) ($_GET['to'] ?? '');
$valid = fn(string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
if (!$valid($to)) { $to = date('Y-m-d'); }
if (!$valid($from)) { $from = date('Y-m-d', strtotime($to . ' -11 months first day of this month')); }
if ($from > $to) { [$from, $to] = [$to, $from]; }
if ((strtotime($to) - strtotime($from)) > 86400 * 3660) { $from = date('Y-m-d', strtotime($to . ' -10 years')); }

$cacheKey = 'dash_' . user_role() . "_{$from}_{$to}";
$cached = $_SESSION[$cacheKey] ?? null;
if ($cached && $cached['t'] > time() - 20 && empty($_GET['fresh'])) {
    json_out($cached['d']);
}

$out = ['ok' => true, 'from' => $from, 'to' => $to, 'stats' => [], 'charts' => [], 'lists' => []];
$s = &$out['stats'];

if (can('beneficiaries')) {
    $s['beneficiaries'] = (int) fetch_val("SELECT COUNT(*) FROM beneficiaries WHERE status = 'active'");
    $s['beneficiaries_new'] = (int) fetch_val('SELECT COUNT(*) FROM beneficiaries WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)', [$from, $to]);
}
if (can('projects')) {
    $s['projects'] = (int) fetch_val("SELECT COUNT(*) FROM projects WHERE status = 'active'");
    $s['projects_total'] = (int) fetch_val('SELECT COUNT(*) FROM projects');
}
if (can('donations')) {
    $own = user_role() === 'donor' ? ' AND dn.user_id = ' . user_id() : '';
    $s['donations'] = (float) fetch_val("SELECT COALESCE(SUM(d.amount),0) FROM donations d JOIN donors dn ON dn.id = d.donor_id WHERE d.status = 'received' AND d.donation_type = 'cash' AND d.donated_on BETWEEN ? AND ?$own", [$from, $to]);
    $s['donations_all'] = (float) fetch_val("SELECT COALESCE(SUM(d.amount),0) FROM donations d JOIN donors dn ON dn.id = d.donor_id WHERE d.status = 'received' AND d.donation_type = 'cash'$own");
    $s['donations_count'] = (int) fetch_val("SELECT COUNT(*) FROM donations d JOIN donors dn ON dn.id = d.donor_id WHERE d.status = 'received' AND d.donated_on BETWEEN ? AND ?$own", [$from, $to]);
}
if (can('volunteers')) {
    $s['volunteers'] = (int) fetch_val("SELECT COUNT(*) FROM volunteers WHERE status = 'active'");
    $s['volunteer_hours'] = (float) fetch_val("SELECT COALESCE(SUM(hours),0) FROM attendance WHERE status <> 'absent' AND work_date BETWEEN ? AND ?", [$from, $to]);
}
if (can('campaigns')) {
    $s['campaigns'] = (int) fetch_val("SELECT COUNT(*) FROM campaigns WHERE status = 'active'");
}
if (can('inventory')) {
    $s['inventory_units'] = (int) fetch_val('SELECT COALESCE(SUM(sl.quantity),0) FROM stock_levels sl JOIN inventory_items i ON i.id = sl.item_id WHERE i.status = \'active\'');
    $s['inventory_items'] = (int) fetch_val("SELECT COUNT(*) FROM inventory_items WHERE status = 'active'");
    $s['low_stock'] = (int) fetch_val("SELECT COUNT(*) FROM (SELECT i.id FROM inventory_items i LEFT JOIN stock_levels s ON s.item_id = i.id WHERE i.status = 'active' GROUP BY i.id, i.reorder_level HAVING COALESCE(SUM(s.quantity),0) <= i.reorder_level) t");
}
if (can('emergencies')) {
    $s['emergencies'] = (int) fetch_val("SELECT COUNT(*) FROM emergencies WHERE status IN ('reported','responding','stabilized')");
    $s['critical'] = (int) fetch_val("SELECT COUNT(*) FROM emergencies WHERE priority IN ('critical','high') AND status IN ('reported','responding','stabilized')");
}

/* ---- charts ---- */
$ch = &$out['charts'];
$months = [];
for ($t = max(strtotime(date('Y-m-01', strtotime($from))), strtotime(date('Y-m-01', strtotime($to)) . ' -35 months')); $t <= strtotime($to) && count($months) < 40; $t = strtotime('+1 month', $t)) {
    $months[date('Y-m', $t)] = date('M y', $t);
}
if (can('donations')) {
    $own = user_role() === 'donor' ? ' AND dn.user_id = ' . user_id() : '';
    $rows = fetch_all("SELECT DATE_FORMAT(d.donated_on,'%Y-%m') m, SUM(d.amount) v FROM donations d JOIN donors dn ON dn.id = d.donor_id WHERE d.status='received' AND d.donated_on BETWEEN ? AND ?$own GROUP BY m", [$from, $to]);
    $map = array_column($rows, 'v', 'm');
    $ch['donations_trend'] = ['labels' => array_values($months), 'data' => array_map(fn($k) => round((float) ($map[$k] ?? 0), 2), array_keys($months))];
    $ch['donations_category'] = array_map(fn($r) => ['label' => $r['name'], 'value' => (float) $r['v']], fetch_all("SELECT dc.name, SUM(d.amount) v FROM donations d JOIN donors dn ON dn.id = d.donor_id JOIN donation_categories dc ON dc.id = d.category_id WHERE d.status='received' AND d.donated_on BETWEEN ? AND ?$own GROUP BY dc.id, dc.name ORDER BY v DESC", [$from, $to]));
}
if (can('beneficiaries')) {
    $rows = fetch_all("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) v FROM beneficiaries WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY) GROUP BY m", [$from, $to]);
    $map = array_column($rows, 'v', 'm');
    $ch['beneficiary_trend'] = ['labels' => array_values($months), 'data' => array_map(fn($k) => (int) ($map[$k] ?? 0), array_keys($months))];
    $ch['beneficiary_region'] = array_map(fn($r) => ['label' => $r['name'], 'value' => (int) $r['v']], fetch_all("SELECT COALESCE(r.name,'Unknown') name, COUNT(*) v FROM beneficiaries b LEFT JOIN regions r ON r.id = b.region_id WHERE b.status='active' GROUP BY r.id, r.name ORDER BY v DESC LIMIT 8"));
}
if (can('projects')) {
    $ch['projects_status'] = array_map(fn($r) => ['label' => label($r['status']), 'value' => (int) $r['v']], fetch_all('SELECT status, COUNT(*) v FROM projects GROUP BY status'));
    $ch['project_budget'] = array_map(fn($r) => ['label' => $r['code'], 'budget' => (float) $r['budget'], 'spent' => (float) $r['spent']], fetch_all("SELECT code, budget, spent FROM projects WHERE status IN ('active','completed') ORDER BY budget DESC LIMIT 7"));
}
if (can('volunteers')) {
    $rows = fetch_all("SELECT DATE_FORMAT(work_date,'%Y-%m') m, SUM(hours) v FROM attendance WHERE status <> 'absent' AND work_date BETWEEN ? AND ? GROUP BY m", [$from, $to]);
    $map = array_column($rows, 'v', 'm');
    $ch['volunteer_hours'] = ['labels' => array_values($months), 'data' => array_map(fn($k) => round((float) ($map[$k] ?? 0), 1), array_keys($months))];
}
if (can('inventory')) {
    $ch['inventory_category'] = array_map(fn($r) => ['label' => label($r['category']), 'value' => (int) $r['v']], fetch_all("SELECT i.category, COALESCE(SUM(s.quantity),0) v FROM inventory_items i LEFT JOIN stock_levels s ON s.item_id = i.id GROUP BY i.category HAVING COALESCE(SUM(s.quantity),0) > 0 ORDER BY v DESC"));
}

/* ---- lists ---- */
$l = &$out['lists'];
if (can('campaigns')) {
    $l['campaigns'] = fetch_all("SELECT c.id, c.name, c.target_amount, COALESCE(SUM(CASE WHEN d.status='received' THEN d.amount END),0) raised FROM campaigns c LEFT JOIN donations d ON d.campaign_id = c.id WHERE c.status = 'active' GROUP BY c.id, c.name, c.target_amount ORDER BY c.id DESC LIMIT 5");
}
if (can('events')) {
    $l['events'] = fetch_all('SELECT id, title, event_type, event_date, location FROM events WHERE event_date >= NOW() ORDER BY event_date LIMIT 5');
}
if (can('emergencies')) {
    $l['emergencies'] = fetch_all("SELECT id, code, title, priority, status, progress, affected_people FROM emergencies WHERE status IN ('reported','responding','stabilized') ORDER BY FIELD(priority,'critical','high','medium','low'), id DESC LIMIT 5");
}
if (can('inventory')) {
    $l['low_stock'] = fetch_all("SELECT i.id, i.name, i.unit, i.reorder_level, COALESCE(SUM(s.quantity),0) qty FROM inventory_items i LEFT JOIN stock_levels s ON s.item_id = i.id WHERE i.status='active' GROUP BY i.id, i.name, i.unit, i.reorder_level HAVING COALESCE(SUM(s.quantity),0) <= i.reorder_level ORDER BY COALESCE(SUM(s.quantity),0) / NULLIF(i.reorder_level,0) LIMIT 5");
}
if (can('audit')) {
    $l['activity'] = fetch_all('SELECT a.action, a.summary, a.created_at, u.name user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE a.action NOT IN (\'login\',\'logout\') ORDER BY a.id DESC LIMIT 8');
} else {
    $l['activity'] = fetch_all('SELECT a.action, a.summary, a.created_at, u.name user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE a.user_id = ? AND a.action NOT IN (\'login\',\'logout\') ORDER BY a.id DESC LIMIT 8', [user_id()]);
}

$_SESSION[$cacheKey] = ['t' => time(), 'd' => $out];
json_out($out);
