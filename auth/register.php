<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

if (current_user()) {
    redirect('dashboard.php');
}
if (setting('allow_registration', '1') !== '1') {
    flash('warning', 'Self-registration is currently disabled. Please contact an administrator.');
    redirect('login.php');
}
$errors = [];
$v = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'volunteer'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors['_'] = 'Security token expired. Please try again.';
    } else {
        $v['name'] = trim((string) ($_POST['name'] ?? ''));
        $v['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
        $v['phone'] = trim((string) ($_POST['phone'] ?? ''));
        $v['role'] = in_array($_POST['role'] ?? '', ['volunteer', 'donor'], true) ? $_POST['role'] : 'volunteer';
        $pw = (string) ($_POST['password'] ?? '');
        if ($v['name'] === '' || mb_strlen($v['name']) > 120) $errors['name'] = 'Enter your full name.';
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 190) $errors['email'] = 'Enter a valid email address.';
        elseif (fetch_val('SELECT 1 FROM users WHERE email = ?', [$v['email']])) $errors['email'] = 'This email is already registered.';
        if ($v['phone'] !== '' && !preg_match('/^[0-9+()\-\s.]{6,30}$/', $v['phone'])) $errors['phone'] = 'Enter a valid phone number.';
        if ($m = password_policy_error($pw)) $errors['password'] = $m;
        elseif ($pw !== (string) ($_POST['password2'] ?? '')) $errors['password2'] = 'Passwords do not match.';
        if (!$errors) {
            // Volunteers need approval; donors can sign in immediately.
            $status = $v['role'] === 'donor' ? 'active' : 'pending';
            q('INSERT INTO users (name, email, password_hash, role, phone, status) VALUES (?,?,?,?,?,?)', [$v['name'], $v['email'], password_hash($pw, PASSWORD_DEFAULT), $v['role'], $v['phone'] ?: null, $status]);
            $uid = (int) db()->lastInsertId();
            require_once __DIR__ . '/../includes/entities.php';
            ensure_role_profile($uid);
            audit('register', 'users', $uid, "Self-registered as {$v['role']}: {$v['email']}", $uid);
            notify_roles(['admin'], 'user', 'New registration', "{$v['name']} registered as {$v['role']}" . ($status === 'pending' ? ' and awaits approval.' : '.'), 'admin/users.php', false);
            flash('success', $status === 'pending' ? 'Account created. An administrator must approve it before you can sign in.' : 'Account created. You can now sign in.');
            redirect('login.php');
        }
    }
}
auth_page_start('Create account');
$err = fn(string $k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
?>
<h1 class="auth-title">Create your account</h1>
<p class="auth-sub">Join as a volunteer or donor. Volunteer accounts are approved by an administrator.</p>
<?php if (!empty($errors['_'])): ?><div class="alert alert-danger py-2"><?= e($errors['_']) ?></div><?php endif; ?>
<form method="post" novalidate data-auth-form>
  <?= csrf_field() ?>
  <div class="mb-3"><label class="form-label" for="name">Full name</label><input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e($v['name']) ?>" required maxlength="120"><?= $err('name') ?></div>
  <div class="row g-3 mb-3">
    <div class="col-sm-7"><label class="form-label" for="email">Email</label><input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e($v['email']) ?>" required><?= $err('email') ?></div>
    <div class="col-sm-5"><label class="form-label" for="phone">Phone</label><input class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" type="tel" id="phone" name="phone" value="<?= e($v['phone']) ?>"><?= $err('phone') ?></div>
  </div>
  <div class="mb-3"><label class="form-label">I want to join as</label>
    <div class="role-pick">
      <label><input type="radio" name="role" value="volunteer" <?= $v['role'] === 'volunteer' ? 'checked' : '' ?>><span><i class="bi bi-person-raised-hand"></i> Volunteer</span></label>
      <label><input type="radio" name="role" value="donor" <?= $v['role'] === 'donor' ? 'checked' : '' ?>><span><i class="bi bi-person-heart"></i> Donor</span></label>
    </div></div>
  <div class="row g-3 mb-1">
    <div class="col-sm-6"><label class="form-label" for="password">Password</label><input class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" type="password" id="password" name="password" required autocomplete="new-password"><?= $err('password') ?></div>
    <div class="col-sm-6"><label class="form-label" for="password2">Confirm password</label><input class="form-control <?= isset($errors['password2']) ? 'is-invalid' : '' ?>" type="password" id="password2" name="password2" required autocomplete="new-password"><?= $err('password2') ?></div>
  </div>
  <div class="form-text mb-3">At least 8 characters with letters and numbers.</div>
  <button class="btn btn-primary w-100" type="submit" data-loading-text="Creating account…"><span>Create account</span></button>
</form>
<p class="text-center mt-4 mb-0 small text-muted">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
<?php auth_page_end();
