<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require __DIR__ . '/../../includes/view_helpers.php';
require_perm('donations', 'view');
$d = load_row_or_404('donations', (int) ($_GET['id'] ?? 0));
$donor = fetch_one('SELECT * FROM donors WHERE id = ?', [$d['donor_id']]);
page_start(['title' => 'Receipt ' . $d['receipt_no'], 'active' => 'donations', 'no_header' => true, 'crumbs' => [['Donations', 'modules/donations/index.php'], [$d['receipt_no']]]]);
$logo = setting('org_logo', '');
?>
<div class="page-head no-print"><h1 class="page-title">Donation receipt</h1><div class="page-actions"><a class="btn btn-light" href="<?= e(url('modules/donations/index.php')) ?>"><i class="bi bi-arrow-left"></i> Back</a><button class="btn btn-primary" data-print><i class="bi bi-printer"></i> Print / save as PDF</button></div></div>
<div class="receipt">
  <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div class="d-flex align-items-center gap-3"><img src="<?= e($logo ? url('uploads/' . $logo) : asset('images/logo-mark.svg')) ?>" alt="" width="52" height="52" style="object-fit:contain">
      <div><div class="h5 m-0"><?= e(org_name()) ?></div><div class="small text-muted"><?= e(setting('org_address', '')) ?><br><?= e(setting('org_email', '')) ?> · <?= e(setting('org_phone', '')) ?></div></div></div>
    <div class="text-end"><div class="small text-muted">RECEIPT NO.</div><div class="h5 m-0"><?= e($d['receipt_no']) ?></div><div class="small text-muted"><?= e(fmt_date($d['donated_on'])) ?></div><?= badge_html($d['status']) ?></div>
  </div>
  <hr>
  <div class="row g-4 mb-4"><div class="col-sm-6"><div class="small text-muted">RECEIVED FROM</div><div class="fw-semibold"><?= e($donor['name']) ?></div><div class="small text-muted"><?= e($donor['email']) ?><br><?= e($donor['address']) ?></div></div>
    <div class="col-sm-6"><div class="small text-muted">DETAILS</div><div>Category: <strong><?= e($d['category_name']) ?></strong></div><div>Type: <strong><?= e(label($d['donation_type'])) ?></strong></div><div>Method: <strong><?= e(label($d['payment_method'])) ?></strong></div><?php if ($d['campaign_name']): ?><div>Campaign: <strong><?= e($d['campaign_name']) ?></strong></div><?php endif; ?></div></div>
  <table class="table"><thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead><tbody>
    <tr><td><?= e($d['donation_type'] === 'in_kind' ? ($d['item_description'] ?: 'In-kind donation') . ' (estimated value)' : 'Cash donation – ' . $d['category_name']) ?><?php if ($d['notes']): ?><div class="small text-muted"><?= e($d['notes']) ?></div><?php endif; ?></td><td class="text-end"><?= e(money($d['amount'])) ?></td></tr></tbody>
    <tfoot><tr><th>Total</th><th class="text-end fs-5"><?= e(money($d['amount'])) ?></th></tr></tfoot></table>
  <p class="text-center text-muted mt-4 mb-0">Thank you for your generosity. Every contribution makes a difference.<br><span class="small">This receipt was generated electronically by <?= e(org_name()) ?> and is valid without a signature.</span></p>
</div>
<?php page_end();
