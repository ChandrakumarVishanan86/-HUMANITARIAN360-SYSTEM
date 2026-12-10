<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_user()) {
    redirect('dashboard.php');
}
$error = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Security token expired. Please try again.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $error = attempt_login($email, (string) ($_POST['password'] ?? ''));
        if ($error === null) {
            redirect('dashboard.php');
        }
    }
}
auth_page_start('Sign in');
?>
<h1 class="auth-title">Welcome back</h1>
<p class="auth-sub">Sign in to continue to your dashboard.</p>
<?php if ($error): ?><div class="alert alert-danger py-2" role="alert"><i class="bi bi-exclamation-circle me-1"></i><?= e($error) ?></div><?php endif; ?>
<form method="post" novalidate data-auth-form autocomplete="on">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label class="form-label" for="email">Email address</label>
    <div class="input-icon"><i class="bi bi-envelope"></i><input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username" placeholder="you@organization.org"></div>
  </div>
  <div class="mb-2">
    <label class="form-label d-flex justify-content-between" for="password"><span>Password</span><a href="<?= e(url('auth/forgot.php')) ?>" class="small">Forgot password?</a></label>
    <div class="input-icon"><i class="bi bi-lock"></i><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
      <button type="button" class="pw-toggle" data-pw-toggle aria-label="Show password"><i class="bi bi-eye"></i></button></div>
  </div>
  <button class="btn btn-primary w-100 mt-3" type="submit" data-loading-text="Signing in…"><span>Sign in</span></button>
</form>
<?php if (setting('allow_registration', '1') === '1'): ?>
<p class="text-center mt-4 mb-0 small text-muted">New volunteer or donor? <a href="<?= e(url('auth/register.php')) ?>">Create an account</a></p>
<?php endif; ?>
<?php if (cfg('app.env') === 'local'): ?>
<details class="demo-box mt-4"><summary><i class="bi bi-key me-1"></i>Demo accounts</summary>
  <table class="table table-sm mb-0"><tbody>
    <tr><td>Admin</td><td><code>admin@h360.org</code></td><td><code>Admin@123</code></td></tr>
    <tr><td>Manager</td><td><code>manager@h360.org</code></td><td><code>Manager@123</code></td></tr>
    <tr><td>Staff</td><td><code>staff@h360.org</code></td><td><code>Staff@123</code></td></tr>
    <tr><td>Volunteer</td><td><code>volunteer@h360.org</code></td><td><code>Volunteer@123</code></td></tr>
    <tr><td>Donor</td><td><code>donor@h360.org</code></td><td><code>Donor@123</code></td></tr>
  </tbody></table>
</details>
<?php endif; ?>
<?php auth_page_end();
