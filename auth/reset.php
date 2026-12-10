<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$row = preg_match('/^[a-f0-9]{64}$/', $token)
    ? fetch_one('SELECT pr.id, pr.user_id FROM password_resets pr WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()', [hash('sha256', $token)])
    : null;
$error = null;
if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = (string) ($_POST['password'] ?? '');
    if (!csrf_valid()) {
        $error = 'Security token expired. Please reload the page.';
    } elseif ($m = password_policy_error($pw)) {
        $error = $m;
    } elseif ($pw !== (string) ($_POST['password2'] ?? '')) {
        $error = 'Passwords do not match.';
    } else {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $row['user_id']]);
        q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ?', [$row['user_id']]);
        audit('password', 'users', (int) $row['user_id'], 'Password reset completed', (int) $row['user_id']);
        flash('success', 'Password updated. You can now sign in.');
        redirect('login.php');
    }
}
auth_page_start('Reset password');
if (!$row): ?>
  <h1 class="auth-title">Link expired</h1>
  <div class="alert alert-danger">This reset link is invalid or has expired.</div>
  <a class="btn btn-primary w-100" href="<?= e(url('auth/forgot.php')) ?>">Request a new link</a>
<?php else: ?>
  <h1 class="auth-title">Set a new password</h1>
  <p class="auth-sub">Choose a strong password with letters and numbers.</p>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
  <form method="post" novalidate data-auth-form>
    <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="mb-3"><label class="form-label" for="password">New password</label><input class="form-control" type="password" id="password" name="password" required autocomplete="new-password" autofocus></div>
    <div class="mb-3"><label class="form-label" for="password2">Confirm password</label><input class="form-control" type="password" id="password2" name="password2" required autocomplete="new-password"></div>
    <button class="btn btn-primary w-100" type="submit" data-loading-text="Saving…"><span>Update password</span></button>
  </form>
<?php endif;
auth_page_end();
