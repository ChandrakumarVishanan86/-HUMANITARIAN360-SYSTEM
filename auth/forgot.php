<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

$sent = false;
$devLink = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $recent = (int) fetch_val('SELECT COUNT(*) FROM password_resets pr JOIN users u ON u.id = pr.user_id WHERE u.email = ? AND pr.created_at > (NOW() - INTERVAL 10 MINUTE)', [$email]);
    $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? fetch_one("SELECT id, name, email FROM users WHERE email = ? AND status = 'active'", [$email]) : null;
    if ($user && $recent < 3) {
        $token = bin2hex(random_bytes(32));
        q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$user['id']]);
        q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?, NOW() + INTERVAL 60 MINUTE)', [$user['id'], hash('sha256', $token)]);
        $link = absolute_url('auth/reset.php?token=' . $token);
        audit('password', 'users', (int) $user['id'], 'Password reset requested', (int) $user['id']);
        require_once __DIR__ . '/../includes/mailer.php';
        $mailed = send_mail($user['email'], 'Reset your password', '<p>Hello ' . e($user['name']) . ',</p><p>We received a request to reset your password. This link is valid for 60 minutes:</p><p><a href="' . e($link) . '">Reset my password</a></p><p>If you did not request this, you can ignore this email.</p>');
        // Local development convenience: with email disabled, show the link instead of silently failing.
        if (!$mailed && cfg('app.env') === 'local') {
            $devLink = $link;
        }
    }
    $sent = true; // same response whether or not the account exists (prevents user enumeration)
}
auth_page_start('Forgot password');
?>
<h1 class="auth-title">Forgot your password?</h1>
<p class="auth-sub">Enter your email and we'll send you a link to reset it.</p>
<?php if ($sent): ?>
  <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>If an account exists for that email, a reset link has been sent. It expires in 60 minutes.</div>
  <?php if ($devLink): ?><div class="alert alert-warning small"><strong>Local mode:</strong> email sending is not configured, so here is your reset link:<br><a href="<?= e($devLink) ?>" class="text-break"><?= e($devLink) ?></a><br><span class="text-muted">Configure SMTP in Settings → Email to send real emails. This box is hidden when <code>app.env</code> is <code>production</code>.</span></div><?php endif; ?>
<?php else: ?>
<form method="post" novalidate data-auth-form>
  <?= csrf_field() ?>
  <div class="mb-3"><label class="form-label" for="email">Email address</label>
    <div class="input-icon"><i class="bi bi-envelope"></i><input class="form-control" type="email" id="email" name="email" required autofocus placeholder="you@organization.org"></div></div>
  <button class="btn btn-primary w-100" type="submit" data-loading-text="Sending…"><span>Send reset link</span></button>
</form>
<?php endif; ?>
<p class="text-center mt-4 mb-0 small"><a href="<?= e(url('login.php')) ?>"><i class="bi bi-arrow-left"></i> Back to sign in</a></p>
<?php auth_page_end();
