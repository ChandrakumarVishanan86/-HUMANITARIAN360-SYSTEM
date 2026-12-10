<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/crud.php';
require_perm('audit', 'view');
page_start(['title' => 'Login History', 'active' => 'logins', 'subtitle' => 'Successful and failed sign-in attempts.']);
render_crud('login_history', ['per_page' => 20]);
page_end(['js/crud.js']);
