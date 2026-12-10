<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

// Logout is a state-changing action: require POST + CSRF, or a valid token on GET (the link carries it).
$ok = ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) || (isset($_GET['t']) && hash_equals(csrf_token(), (string) $_GET['t']));
if (current_user() && !$ok) {
    redirect('dashboard.php?logout=confirm');
}
logout_user();
start_session();
flash('success', 'You have been signed out.');
redirect('login.php');
