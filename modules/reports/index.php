<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/reports.php';
require_perm('reports', 'view');

$cat = report_catalog();
$key = (string) ($_GET['report'] ?? 'donations');
$key = isset($cat[$key]) && can($cat[$key][2], 'view') ? $key : (array_key_first(array_filter($cat, fn($c) => can($c[2], 'view'))) ?? 'donations');
$valid = fn(string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$to = $valid((string) ($_GET['to'] ?? '')) ? $_GET['to'] : date('Y-m-d');
$from = $valid((string) ($_GET['from'] ?? '')) ? $_GET['from'] : date('Y-m-d', strtotime('-12 months'));
if ($from > $to) { [$from, $to] = [$to, $from]; }
$rep = build_report($key, $from, $to);
$qs = http_build_query(['report' => $key, 'from' => $from, 'to' => $to]);
$shown = array_slice($rep['rows'], 0, 300);
page_start(['title' => 'Reports', 'active' => 'reports', 'subtitle' => 'Generate, review and export reports as PDF or CSV.']);
?>
<div class="row g-3">
  <div class="col-lg-3"><div class="panel p-2"><nav class="d-grid gap-1">
    <?php foreach ($cat as $k => $c): if (!can($c[2], 'view')) continue; ?>
      <a class="nav-link-item<?= $k === $key ? ' active' : '' ?>" href="<?= e(url('modules/reports/index.php?report=' . $k . '&from=' . $from . '&to=' . $to)) ?>"><i class="bi bi-<?= e($c[1]) ?>"></i><span><?= e($c[0]) ?></span></a>
    <?php endforeach; ?></nav></div></div>
  <div class="col-lg-9">
    <div class="panel mb-3">
      <form class="d-flex flex-wrap align-items-end gap-2" method="get">
        <input type="hidden" name="report" value="<?= e($key) ?>">
        <?php if ($cat[$key][3]): ?>
          <div><label class="form-label">From <span class="text-muted fw-normal">(<?= e($cat[$key][4]) ?>)</span></label><input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>"></div>
          <div><label class="form-label">To</label><input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>"></div>
          <button class="btn btn-primary btn-sm">Apply</button>
        <?php else: ?><span class="text-muted small">This report shows current stock levels and is not date-filtered.</span><?php endif; ?>
        <span class="flex-grow-1"></span>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('modules/reports/export.php?format=csv&' . $qs)) ?>"><i class="bi bi-filetype-csv"></i> CSV</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('modules/reports/export.php?format=pdf&' . $qs)) ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
      </form>
    </div>
    <div class="row g-3 mb-3 stagger"><?php foreach ($rep['summary'] as $k => $v): ?><div class="col-sm-4"><div class="stat-card"><div class="stat-ico tone-blue"><i class="bi bi-<?= e($cat[$key][1]) ?>"></i></div><div><div class="stat-label"><?= e($k) ?></div><div class="stat-value" style="font-size:1.25rem"><?= e($v) ?></div></div></div></div><?php endforeach; ?></div>
    <div class="panel panel-flush"><div class="panel-head"><h3><?= e($cat[$key][0]) ?></h3><span class="text-muted small"><?= number_format(count($rep['rows'])) ?> rows<?= count($rep['rows']) > 300 ? ' (showing first 300 – export for all)' : '' ?></span></div>
      <div class="table-wrap"><table class="h-table"><thead><tr><?php foreach ($rep['columns'] as $c): ?><th class="<?= in_array($c[2], ['money', 'int', 'dec'], true) ? 'num' : '' ?>"><?= e($c[1]) ?></th><?php endforeach; ?></tr></thead><tbody>
        <?php foreach ($shown as $r): ?><tr><?php foreach ($rep['columns'] as $c): ?><td class="<?= in_array($c[2], ['money', 'int', 'dec'], true) ? 'num' : '' ?>"><?= e(report_cell($c, $r)) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
        <?php if (!$shown): ?><tr><td colspan="<?= count($rep['columns']) ?>"><div class="empty-state"><div class="empty-icon"><i class="bi bi-file-earmark-x"></i></div><h3>No data for this period</h3><p class="mb-0">Try widening the date range.</p></div></td></tr><?php endif; ?>
      </tbody></table></div></div>
  </div>
</div>
<?php page_end();
