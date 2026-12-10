<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/crud.php';
require_perm('users', 'view');
page_start(['title' => 'Users', 'active' => 'users', 'subtitle' => 'Manage accounts, roles and approvals.']);
render_crud('users', ['add_label' => 'Add user']);
page_end(['js/crud.js']);
