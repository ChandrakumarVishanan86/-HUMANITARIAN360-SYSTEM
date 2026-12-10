<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require_perm('settings', 'view');
$modules = ['beneficiaries' => 'Beneficiaries & households', 'projects' => 'Projects', 'events' => 'Events', 'emergencies' => 'Emergency response', 'campaigns' => 'Campaigns', 'donations' => 'Donations', 'donors' => 'Donors & categories',
    'volunteers' => 'Volunteers', 'inventory' => 'Inventory & warehouses', 'reports' => 'Reports', 'users' => 'User management', 'settings' => 'Settings & roles', 'audit' => 'Audit & login logs'];
$roles = ['manager', 'staff', 'volunteer', 'donor'];
$isAdmin = user_role() === 'admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) { http_response_code(403); exit('Only administrators can change permissions.'); }
    csrf_require();
    $in = $_POST['p'] ?? [];
    db()->beginTransaction();
    foreach ($roles as $r) {
        foreach ($modules as $m => $_) {
            $v = fn($a) => !empty($in[$r][$m][$a]) ? 1 : 0;
            $view = $v('view');
            $row = [$view, $view & $v('create'), $view & $v('edit'), $view & $v('delete')];
            q('INSERT INTO role_permissions (role, module, can_view, can_create, can_edit, can_delete) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE can_view = VALUES(can_view), can_create = VALUES(can_create), can_edit = VALUES(can_edit), can_delete = VALUES(can_delete)', [$r, $m, ...$row]);
        }
    }
    db()->commit();
    audit('settings', 'role_permissions', null, 'Updated role permissions matrix');
    flash('success', 'Permissions updated. They apply immediately.');
    redirect('admin/permissions.php');
}
$matrix = perm_matrix();
page_start(['title' => 'Roles & Permissions', 'active' => 'permissions', 'subtitle' => 'Control what each role can view, create, edit and delete. Administrators always have full access.']);
?>
<form method="post" class="panel panel-flush">
  <?= csrf_field() ?>
  <div class="panel-head"><h3>Permission matrix</h3><?php if ($isAdmin): ?><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check2"></i> Save changes</button><?php endif; ?></div>
  <div class="table-wrap"><table class="h-table"><thead><tr><th>Module</th><?php foreach ($roles as $r): ?><th class="text-center" colspan="1"><?= e(ROLES[$r]) ?><div class="fw-normal text-muted" style="text-transform:none;letter-spacing:0">View · Add · Edit · Delete</div></th><?php endforeach; ?></tr></thead><tbody>
  <?php foreach ($modules as $m => $lab): ?><tr><td class="fw-semibold"><?= e($lab) ?></td>
    <?php foreach ($roles as $r): $p = $matrix[$r][$m] ?? []; ?><td class="text-center"><div class="d-inline-flex gap-2">
      <?php foreach (['view', 'create', 'edit', 'delete'] as $a): ?><input class="form-check-input" type="checkbox" name="p[<?= e($r) ?>][<?= e($m) ?>][<?= $a ?>]" value="1" title="<?= e(ucfirst($a)) ?>" aria-label="<?= e("$r $m $a") ?>" <?= !empty($p[$a]) ? 'checked' : '' ?> <?= $isAdmin ? '' : 'disabled' ?>><?php endforeach; ?></div></td><?php endforeach; ?></tr><?php endforeach; ?>
  </tbody></table></div>
  <div class="p-3 small text-muted border-top"><i class="bi bi-info-circle"></i> "Add", "Edit" and "Delete" require "View". Volunteers and donors are additionally restricted to their own records for volunteer and donation data.</div>
</form>
<?php page_end();
