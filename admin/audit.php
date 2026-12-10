<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/crud.php';
require_perm('audit', 'view');
page_start(['title' => 'Audit Logs', 'active' => 'audit', 'subtitle' => 'Every important action, who did it and when.']);
render_crud('audit_logs', ['per_page' => 20]);
page_end(['js/crud.js']);
