<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require_perm('settings', 'view');
$canEdit = can('settings', 'edit');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) { http_response_code(403); exit('Forbidden'); }
    csrf_require();
    $section = (string) ($_POST['section'] ?? '');
    $t = fn(string $k, int $max = 255) => mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max);
    if ($section === 'org') {
        if ($t('org_name') === '') { $errors[] = 'Organization name is required.'; }
        if ($t('org_email') !== '' && !filter_var($t('org_email'), FILTER_VALIDATE_EMAIL)) { $errors[] = 'Enter a valid organization email.'; }
        if (!$errors) {
            foreach (['org_name', 'org_tagline', 'org_email', 'org_phone', 'org_address', 'org_registration'] as $k) { set_setting($k, $t($k)); }
            set_setting('currency_symbol', $t('currency_symbol', 10) ?: 'Rs.');
            set_setting('currency_code', strtoupper($t('currency_code', 3)) ?: 'LKR');
            if (!empty($_FILES['org_logo']['name'])) {
                try { set_setting('org_logo', store_image_upload($_FILES['org_logo'], 'logos')); } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }
            }
        }
    } elseif ($section === 'system') {
        set_setting('allow_registration', isset($_POST['allow_registration']) ? '1' : '0');
        set_setting('low_stock_alerts', isset($_POST['low_stock_alerts']) ? '1' : '0');
    } elseif ($section === 'mail' || $section === 'mail_test') {
        $from = $t('mail_from', 190);
        if ($from !== '' && !filter_var($from, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Enter a valid "from" email address.'; }
        $port = (int) $t('smtp_port', 5);
        if ($port < 1 || $port > 65535) { $errors[] = 'SMTP port must be between 1 and 65535.'; }
        if (!$errors) {
            set_setting('mail_enabled', isset($_POST['mail_enabled']) ? '1' : '0');
            set_setting('mail_from', $from);
            set_setting('smtp_host', $t('smtp_host', 190));
            set_setting('smtp_port', (string) $port);
            set_setting('smtp_secure', in_array($_POST['smtp_secure'] ?? '', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_secure'] : 'tls');
            set_setting('smtp_user', $t('smtp_user', 190));
            if (($pw = (string) ($_POST['smtp_pass'] ?? '')) !== '') { set_setting('smtp_pass', $pw); }
            if ($section === 'mail_test') {
                require_once __DIR__ . '/../includes/mailer.php';
                $ok = send_mail((string) current_user()['email'], 'HUMANITARIAN360 test email', '<p>This is a test email. Your SMTP settings work.</p>', true);
                if ($ok) { flash('success', 'Test email sent to ' . current_user()['email'] . '.'); } else { flash('error', 'Test email failed: ' . (string) fetch_val("SELECT error FROM email_log ORDER BY id DESC LIMIT 1")); }
                audit('settings', 'settings', null, 'Sent SMTP test email');
                redirect('admin/settings.php#t-mail');
            }
        }
    }
    if (!$errors) {
        audit('settings', 'settings', null, 'Updated ' . $section . ' settings');
        flash('success', 'Settings saved.');
        redirect('admin/settings.php#t-' . $section);
    }
    flash('error', implode(' ', $errors));
    redirect('admin/settings.php#t-' . $section);
}
$S = fn(string $k, string $d = '') => e(setting($k, $d));
$dis = $canEdit ? '' : 'disabled';
page_start(['title' => 'Settings', 'active' => 'settings', 'subtitle' => 'Organization profile, system behaviour and email.']);
?>
<div data-tabs>
<div class="tabs-h"><button class="on" data-tab="t-org">Organization</button><button data-tab="t-system">System</button><button data-tab="t-mail">Email (PHPMailer)</button></div>
<div class="tab-pane-h on" id="t-org"><form class="panel" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="section" value="org"><div class="row g-3">
  <div class="col-md-6"><label class="form-label">Organization name *</label><input class="form-control" name="org_name" value="<?= $S('org_name') ?>" required maxlength="150" <?= $dis ?>></div>
  <div class="col-md-6"><label class="form-label">Tagline</label><input class="form-control" name="org_tagline" value="<?= $S('org_tagline') ?>" maxlength="200" <?= $dis ?>></div>
  <div class="col-md-4"><label class="form-label">Email</label><input class="form-control" type="email" name="org_email" value="<?= $S('org_email') ?>" <?= $dis ?>></div>
  <div class="col-md-4"><label class="form-label">Phone</label><input class="form-control" name="org_phone" value="<?= $S('org_phone') ?>" <?= $dis ?>></div>
  <div class="col-md-4"><label class="form-label">Registration number</label><input class="form-control" name="org_registration" value="<?= $S('org_registration') ?>" <?= $dis ?>></div>
  <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="org_address" value="<?= $S('org_address') ?>" <?= $dis ?>></div>
  <div class="col-md-3"><label class="form-label">Currency symbol</label><input class="form-control" name="currency_symbol" value="<?= $S('currency_symbol', 'Rs.') ?>" maxlength="10" <?= $dis ?>></div>
  <div class="col-md-3"><label class="form-label">Currency code</label><input class="form-control" name="currency_code" value="<?= $S('currency_code', 'LKR') ?>" maxlength="3" <?= $dis ?>></div>
  <div class="col-md-6"><label class="form-label">Logo (JPG/PNG/WEBP, max 2 MB)</label><input class="form-control" type="file" name="org_logo" accept="image/png,image/jpeg,image/webp" <?= $dis ?>></div>
  <?php if (setting('org_logo')): ?><div class="col-12"><img src="<?= e(url('uploads/' . setting('org_logo'))) ?>" alt="Logo" height="56"></div><?php endif; ?>
  <?php if ($canEdit): ?><div class="col-12"><button class="btn btn-primary">Save organization</button></div><?php endif; ?></div></form></div>
<div class="tab-pane-h" id="t-system"><form class="panel" method="post"><?= csrf_field() ?><input type="hidden" name="section" value="system">
  <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" id="s1" name="allow_registration" <?= setting('allow_registration', '1') === '1' ? 'checked' : '' ?> <?= $dis ?>><label class="form-check-label" for="s1"><strong>Allow self-registration</strong><div class="text-muted small">Volunteers and donors can create their own accounts (volunteers need approval).</div></label></div>
  <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" id="s2" name="low_stock_alerts" <?= setting('low_stock_alerts', '1') === '1' ? 'checked' : '' ?> <?= $dis ?>><label class="form-check-label" for="s2"><strong>Low-stock alerts</strong><div class="text-muted small">Notify staff when an item falls to its reorder level.</div></label></div>
  <?php if ($canEdit): ?><button class="btn btn-primary">Save system settings</button><?php endif; ?></form></div>
<div class="tab-pane-h" id="t-mail"><form class="panel" method="post"><?= csrf_field() ?><input type="hidden" name="section" value="mail"><div class="row g-3">
  <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="m1" name="mail_enabled" <?= setting('mail_enabled', '0') === '1' ? 'checked' : '' ?> <?= $dis ?>><label class="form-check-label" for="m1"><strong>Send email notifications</strong><div class="text-muted small">Uses PHPMailer over SMTP. Notifications are always shown in-app regardless.</div></label></div></div>
  <div class="col-md-6"><label class="form-label">From address</label><input class="form-control" type="email" name="mail_from" value="<?= $S('mail_from') ?>" <?= $dis ?>></div>
  <div class="col-md-6"><label class="form-label">SMTP host</label><input class="form-control" name="smtp_host" value="<?= $S('smtp_host') ?>" <?= $dis ?>></div>
  <div class="col-md-3"><label class="form-label">Port</label><input class="form-control" type="number" name="smtp_port" value="<?= $S('smtp_port', '587') ?>" <?= $dis ?>></div>
  <div class="col-md-3"><label class="form-label">Encryption</label><select class="form-select" name="smtp_secure" <?= $dis ?>><?php foreach (['tls' => 'STARTTLS (587)', 'ssl' => 'SSL/TLS (465)', 'none' => 'None'] as $k => $l): ?><option value="<?= $k ?>" <?= setting('smtp_secure', 'tls') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">Username</label><input class="form-control" name="smtp_user" value="<?= $S('smtp_user') ?>" autocomplete="off" <?= $dis ?>></div>
  <div class="col-md-3"><label class="form-label">Password</label><input class="form-control" type="password" name="smtp_pass" placeholder="<?= setting('smtp_pass') ? '•••••••• (unchanged)' : '' ?>" autocomplete="new-password" <?= $dis ?>></div>
  <?php if ($canEdit): ?><div class="col-12 d-flex gap-2"><button class="btn btn-primary">Save email settings</button><button class="btn btn-light" name="section" value="mail_test" type="submit"><i class="bi bi-send"></i> Save &amp; send test to me</button></div><?php endif; ?></div></form></div>
</div>
<?php page_end();
