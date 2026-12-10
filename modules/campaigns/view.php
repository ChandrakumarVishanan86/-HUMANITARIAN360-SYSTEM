<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require __DIR__ . '/../../includes/view_helpers.php';
require_perm('campaigns', 'view');
$id = (int) ($_GET['id'] ?? 0);
$c = load_row_or_404('campaigns', $id);
$donors = (int) fetch_val("SELECT COUNT(DISTINCT donor_id) FROM donations WHERE campaign_id = ? AND status = 'received'", [$id]);
$days = $c['end_date'] ? (int) ceil((strtotime($c['end_date']) - time()) / 86400) : null;
$pct = (int) $c['pct'];
page_start(['title' => $c['name'], 'active' => 'campaigns', 'subtitle' => $c['objective'] ?: 'Fundraising campaign',
    'crumbs' => [['Campaigns', 'modules/campaigns/index.php'], [$c['name']]],
    'actions' => '<a class="btn btn-light" href="' . e(url('modules/campaigns/index.php')) . '"><i class="bi bi-arrow-left"></i> Back</a>']);
?>
<div class="row g-3 mb-3 stagger">
  <?= stat_mini('Raised', e(money($c['raised'])), 'green', 'cash-coin') ?>
  <?= stat_mini('Target', e(money($c['target_amount'])), 'blue', 'bullseye') ?>
  <?= stat_mini('Donors', (string) $donors, 'violet', 'person-heart') ?>
  <?= stat_mini($days === null ? 'Open-ended' : ($days >= 0 ? 'Days remaining' : 'Ended'), $days === null ? '—' : (string) abs($days), 'amber', 'hourglass-split') ?>
</div>
<div class="panel mb-3"><div class="d-flex justify-content-between mb-2"><strong>Campaign progress</strong><?= badge_html($c['status']) ?></div><?= progress_html(min(100, $pct)) ?>
  <div class="small text-muted mt-2"><?= e(money($c['raised'])) ?> raised of <?= e(money($c['target_amount'])) ?> (<?= $pct ?>%)<?= $c['project_name'] ? ' · Funds project: ' . e($c['project_name']) : '' ?> · <?= e(fmt_date($c['start_date'])) ?> – <?= e(fmt_date($c['end_date'])) ?></div>
  <?php if ($c['description']): ?><p class="mt-3 mb-0 text-muted"><?= nl2br(e($c['description'])) ?></p><?php endif; ?></div>
<h2 class="h6 mb-2">Donations to this campaign</h2>
<?php render_crud('donations', ['parent' => ['field' => 'campaign_id', 'id' => $id], 'add_label' => 'Record donation', 'prefill' => ['campaign_id' => (string) $id], 'compact' => true, 'per_page' => 10]);
page_end(['js/crud.js']);
