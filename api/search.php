<?php
declare(strict_types=1);
define('H360_API', true);
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$term = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($term) < 2) {
    json_out(['ok' => true, 'groups' => new stdClass()]);
}
$like = '%' . addcslashes(mb_substr($term, 0, 60), '%_\\') . '%';
$groups = [];
$role = user_role();
$defs = [
    ['beneficiaries', 'beneficiaries', "SELECT id, full_name AS title, code AS sub FROM beneficiaries WHERE full_name LIKE ? OR code LIKE ? ORDER BY full_name LIMIT 5", 2, 'modules/beneficiaries/view.php?id='],
    ['projects', 'projects', "SELECT id, name AS title, code AS sub FROM projects WHERE name LIKE ? OR code LIKE ? ORDER BY name LIMIT 5", 2, 'modules/projects/view.php?id='],
    ['campaigns', 'campaigns', "SELECT id, name AS title, status AS sub FROM campaigns WHERE name LIKE ? ORDER BY name LIMIT 4", 1, 'modules/campaigns/view.php?id='],
    ['donors', 'donors', "SELECT id, name AS title, donor_type AS sub FROM donors WHERE name LIKE ? ORDER BY name LIMIT 5", 1, 'modules/donations/donors.php?q='],
    ['volunteers', 'volunteers', "SELECT id, full_name AS title, code AS sub FROM volunteers WHERE full_name LIKE ? OR code LIKE ? ORDER BY full_name LIMIT 5", 2, 'modules/volunteers/view.php?id='],
    ['emergencies', 'emergencies', "SELECT id, title, code AS sub FROM emergencies WHERE title LIKE ? OR code LIKE ? ORDER BY id DESC LIMIT 4", 2, 'modules/emergencies/view.php?id='],
    ['inventory', 'inventory', "SELECT id, name AS title, sku AS sub FROM inventory_items WHERE name LIKE ? OR sku LIKE ? ORDER BY name LIMIT 4", 2, 'modules/inventory/stock.php?id='],
];
foreach ($defs as [$key, $module, $sql, $n, $url]) {
    // Volunteers and donors only see their own profile via the module pages; skip broad search for them.
    if (!can($module, 'view') || ($role === 'donor' && $key === 'donors') || ($role === 'volunteer' && $key === 'volunteers')) {
        continue;
    }
    $rows = fetch_all($sql, array_fill(0, $n, $like));
    if ($rows) {
        $groups[$key] = array_map(fn($r) => ['title' => $r['title'], 'sub' => $r['sub'], 'url' => $url . ($key === 'donors' ? rawurlencode($r['title']) : $r['id'])], $rows);
    }
}
json_out(['ok' => true, 'groups' => $groups ?: new stdClass()]);
