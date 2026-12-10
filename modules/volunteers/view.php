<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require __DIR__ . '/../../includes/view_helpers.php';
require_perm('volunteers', 'view');
$id = (int) ($_GET['id'] ?? 0);
$v = load_row_or_404('volunteers', $id);
$att = fetch_one("SELECT COALESCE(SUM(CASE WHEN status <> 'absent' THEN hours END),0) h, COUNT(*) days, SUM(status = 'present') present FROM attendance WHERE volunteer_id = ?", [$id]);
$active = (int) fetch_val("SELECT COUNT(*) FROM volunteer_assignments WHERE volunteer_id = ? AND status IN ('assigned','active')", [$id]);
$rate = (int) $att['days'] ? round(((int) $att['present'] / (int) $att['days']) * 100) : 0;
page_start(['title' => $v['full_name'], 'active' => 'volunteers', 'subtitle' => $v['code'],
    'crumbs' => [['Volunteers', 'modules/volunteers/index.php'], [$v['full_name']]],
    'actions' => '<a class="btn btn-light" href="' . e(url('modules/volunteers/index.php')) . '"><i class="bi bi-arrow-left"></i> Back</a>']);
?>
<div class="row g-3 mb-3 stagger">
  <?= stat_mini('Hours contributed', e(number_format((float) $att['h'], 1)), 'teal', 'clock-history') ?>
  <?= stat_mini('Active assignments', (string) $active, 'blue', 'diagram-3') ?>
  <?= stat_mini('Days logged', (string) (int) $att['days'], 'violet', 'calendar-check') ?>
  <?= stat_mini('Attendance rate', $rate . '%', 'green', 'check2-circle') ?>
</div>
<div class="row g-3" data-tabs>
  <div class="col-lg-4"><div class="panel">
    <div class="d-flex align-items-center gap-3 mb-3"><span class="avatar avatar-initials avatar-lg"><?= e(initials($v['full_name'])) ?></span><div><h2 class="h5 mb-1"><?= e($v['full_name']) ?></h2><?= badge_html($v['status']) ?></div></div>
    <?= kv(['Email' => $v['email'], 'Phone' => $v['phone'], 'Region' => $v['region_name'], 'Availability' => label($v['availability']), 'Joined' => fmt_date($v['joined_on'])]) ?>
    <hr><h3 class="h6">Skills</h3><div class="d-flex flex-wrap gap-1 mb-3"><?php foreach (array_filter(array_map('trim', explode(',', (string) $v['skills']))) as $s): ?><span class="badge-s bs-blue"><?= e($s) ?></span><?php endforeach; if (!$v['skills']) echo '<span class="text-muted">—</span>'; ?></div>
    <h3 class="h6">Experience</h3><p class="text-muted mb-0"><?= nl2br(e($v['experience'] ?: 'No experience recorded.')) ?></p>
  </div></div>
  <div class="col-lg-8">
    <div class="tabs-h"><button class="on" data-tab="t-asg">Assignments</button><button data-tab="t-att">Attendance</button></div>
    <div class="tab-pane-h on" id="t-asg"><?php render_crud('volunteer_assignments', ['parent' => ['field' => 'volunteer_id', 'id' => $id], 'add_label' => 'New assignment', 'compact' => true, 'per_page' => 8, 'empty_title' => 'No assignments yet', 'empty_text' => 'Assign this volunteer to a project or emergency.']); ?></div>
    <div class="tab-pane-h" id="t-att"><?php render_crud('attendance', ['parent' => ['field' => 'volunteer_id', 'id' => $id], 'add_label' => 'Log attendance', 'compact' => true, 'per_page' => 10, 'empty_title' => 'No attendance logged']); ?></div>
  </div>
</div>
<?php page_end(['js/crud.js']);
