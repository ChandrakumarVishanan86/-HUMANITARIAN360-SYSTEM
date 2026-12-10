<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('projects', 'view');
page_start(['title' => 'Projects', 'active' => 'projects', 'subtitle' => 'Plan, budget and track humanitarian projects.']);
render_crud('projects', ['add_label' => 'New project']);
page_end(['js/crud.js', 'js/autoopen.js']);
