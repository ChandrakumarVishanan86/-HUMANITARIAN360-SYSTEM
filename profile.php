<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$u = require_login();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $act = (string) ($_POST['action'] ?? '');
    if ($act === 'profile') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) { $errors[] = 'Enter your name.'; }
        if ($phone !== '' && !preg_match('/^[0-9+()\-\s.]{6,30}$/', $phone)) { $errors[] = 'Enter a valid phone number.'; }
        $avatar = $u['avatar'];
        if (!$errors && !empty($_FILES['avatar']['name'])) {
            try { $new = store_image_upload($_FILES['avatar'], 'avatars'); if ($avatar) { @unlink(H360_ROOT . '/uploads/' . $avatar); } $avatar = $new; } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }
        }
        if (!$errors) {
            q('UPDATE users SET name = ?, phone = ?, avatar = ? WHERE id = ?', [$name, $phone ?: null, $avatar, $u['id']]);
            audit('update', 'users', (int) $u['id'], 'Updated own profile');
            flash('success', 'Profile updated.');
            redirect('profile.php');
        }
    } elseif ($act === 'password') {
        $cur = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $hash = (string) fetch_val('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
        if (!password_verify($cur, $hash)) { $errors[] = 'Your current password is incorrect.'; }
        elseif ($m = password_policy_error($new)) { $errors[] = $m; }
        elseif ($new !== (string) ($_POST['password2'] ?? '')) { $errors[] = 'New passwords do not match.'; }
        else {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            audit('password', 'users', (int) $u['id'], 'Changed own password');
            flash('success', 'Password changed.');
            redirect('profile.php');
        }
    }
    if ($errors) { flash('error', implode(' ', $errors)); redirect('profile.php'); }
}
$recent = fetch_all('SELECT created_at, success, ip_address, user_agent FROM login_history WHERE user_id = ? ORDER BY id DESC LIMIT 6', [$u['id']]);
page_start(['title' => 'My profile', 'active' => '', 'subtitle' => 'Manage your personal details and password.']);
?>
<div class="row g-3">
  <div class="col-lg-7"><form class="panel mb-3" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <div class="d-flex align-items-center gap-3 mb-3"><?= avatar_html($u, 'avatar-lg') ?><div><h2 class="h5 m-0"><?= e($u['name']) ?></h2><div class="text-muted"><?= e($u['email']) ?> · <?= e(ROLES[$u['role']]) ?></div></div></div>
    <div class="row g-3"><div class="col-md-6"><label class="form-label">Full name</label><input class="form-control" name="name" value="<?= e($u['name']) ?>" required maxlength="120"></div>
      <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" type="tel" name="phone" value="<?= e($u['phone']) ?>"></div>
      <div class="col-12"><label class="form-label">Profile photo (JPG/PNG/WEBP, max 2 MB)</label><input class="form-control" type="file" name="avatar" accept="image/png,image/jpeg,image/webp"></div>
      <div class="col-12"><button class="btn btn-primary">Save profile</button></div></div></form>
    <form class="panel" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password"><h2 class="h6">Change password</h2><div class="row g-3">
      <div class="col-12"><label class="form-label">Current password</label><input class="form-control" type="password" name="current" required autocomplete="current-password"></div>
      <div class="col-md-6"><label class="form-label">New password</label><input class="form-control" type="password" name="password" required autocomplete="new-password"></div>
      <div class="col-md-6"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="password2" required autocomplete="new-password"></div>
      <div class="col-12"><button class="btn btn-primary">Update password</button></div></div></form></div>
  <div class="col-lg-5"><div class="panel"><h2 class="h6">Recent sign-ins</h2>
    <?php foreach ($recent as $r): ?><div class="list-row"><div class="ico <?= $r['success'] ? 'tone-green' : 'tone-red' ?>"><i class="bi bi-<?= $r['success'] ? 'check2-circle' : 'x-circle' ?>"></i></div><div><div class="t"><?= $r['success'] ? 'Signed in' : 'Failed attempt' ?></div><div class="s"><?= e(fmt_date($r['created_at'], 'd M Y, H:i')) ?> · <?= e($r['ip_address']) ?></div></div></div><?php endforeach; ?>
    <?php if (!$recent): ?><p class="text-muted mb-0">No sign-ins recorded.</p><?php endif; ?></div></div>
</div>
<?php page_end();
