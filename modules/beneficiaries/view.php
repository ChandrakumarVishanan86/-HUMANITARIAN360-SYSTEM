<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require __DIR__ . '/../../includes/view_helpers.php';
require_perm('beneficiaries', 'view');
$id = (int) ($_GET['id'] ?? 0);
$b = load_row_or_404('beneficiaries', $id);
$hh = $b['household_id'] ? fetch_one('SELECT * FROM households WHERE id = ?', [$b['household_id']]) : null;
$members = $hh ? fetch_all('SELECT id, full_name, relation_to_head, gender FROM beneficiaries WHERE household_id = ? AND id <> ? ORDER BY id', [$hh['id'], $id]) : [];
$tot = fetch_one('SELECT COUNT(*) c, COALESCE(SUM(value),0) v FROM assistance WHERE beneficiary_id = ?', [$id]);
$lastA = fetch_one('SELECT score, eligibility, assessed_on FROM assessments WHERE beneficiary_id = ? ORDER BY assessed_on DESC, id DESC LIMIT 1', [$id]);
audit('view', 'beneficiaries', $id, 'Viewed beneficiary profile ' . $b['code']);
page_start(['title' => $b['full_name'], 'active' => 'beneficiaries', 'subtitle' => $b['code'] . ' · ' . label($b['vulnerability']) . ' vulnerability',
    'crumbs' => [['Beneficiaries', 'modules/beneficiaries/index.php'], [$b['full_name']]],
    'actions' => '<a class="btn btn-light" href="' . e(url('modules/beneficiaries/index.php')) . '"><i class="bi bi-arrow-left"></i> Back</a>']);
?>
<div class="row g-3 mb-3 stagger">
  <?= stat_mini('Assistance received', (string) (int) $tot['c'], 'teal', 'gift') ?>
  <?= stat_mini('Total value', e(money($tot['v'])), 'green', 'cash-stack') ?>
  <?= stat_mini('Latest assessment', $lastA ? (int) $lastA['score'] . '/100' : '—', 'amber', 'clipboard2-pulse') ?>
  <?= stat_mini('Status', badge_html($b['status']), 'blue', 'activity') ?>
</div>
<div class="row g-3" data-tabs>
  <div class="col-lg-4"><div class="panel">
    <div class="d-flex align-items-center gap-3 mb-3"><span class="avatar avatar-initials avatar-lg"><?= e(initials($b['full_name'])) ?></span>
      <div><h2 class="h5 mb-1"><?= e($b['full_name']) ?></h2><?= badge_html($b['status']) ?></div></div>
    <?= kv(['Gender' => label($b['gender']), 'Age' => $b['age'] !== null ? $b['age'] . ' years' : null, 'Date of birth' => fmt_date($b['date_of_birth']), 'National ID' => $b['national_id'], 'Marital status' => label($b['marital_status']), 'Occupation' => $b['occupation'],
        'Phone' => $b['phone'], 'Email' => $b['email'], 'Address' => $b['address'], 'Region' => $b['region_name'], 'Registered' => fmt_date($b['created_at'])]) ?>
    <?php if (in_array('national_id', crud_masked(crud_entity('beneficiaries')), true)): ?><p class="masked-note mt-3 mb-0"><i class="bi bi-eye-slash"></i> Some sensitive fields are hidden for your role.</p><?php endif; ?>
    <?php if ($hh): ?><hr><h3 class="h6">Household <span class="text-muted fw-normal"><?= e($hh['code']) ?></span></h3>
      <?= kv(['Head' => $hh['head_name'], 'Size' => $hh['members_count'] . ' members', 'Housing' => label($hh['housing_type']), 'Monthly income' => money($hh['monthly_income'])]) ?>
      <?php if ($members): ?><div class="mt-3 small text-muted">Other registered members</div><ul class="list-plain"><?php foreach ($members as $m): ?><li class="py-1"><a href="<?= e(url('modules/beneficiaries/view.php?id=' . $m['id'])) ?>"><?= e($m['full_name']) ?></a> <span class="text-muted">· <?= e($m['relation_to_head'] ?: label($m['gender'])) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    <?php endif; ?>
  </div></div>
  <div class="col-lg-8">
    <div class="tabs-h"><button class="on" data-tab="t-assist">Assistance history</button><button data-tab="t-assess">Eligibility &amp; assessments</button></div>
    <div class="tab-pane-h on" id="t-assist"><?php render_crud('assistance', ['parent' => ['field' => 'beneficiary_id', 'id' => $id], 'add_label' => 'Record assistance', 'empty_title' => 'No assistance recorded', 'empty_text' => 'Assistance given to this beneficiary will be listed here.', 'compact' => true, 'per_page' => 10]); ?></div>
    <div class="tab-pane-h" id="t-assess"><?php render_crud('assessments', ['parent' => ['field' => 'beneficiary_id', 'id' => $id], 'add_label' => 'New assessment', 'empty_title' => 'No assessments yet', 'empty_text' => 'Record an eligibility assessment to start the file.', 'compact' => true, 'per_page' => 10]); ?></div>
  </div>
</div>
<?php page_end(['js/crud.js']);
