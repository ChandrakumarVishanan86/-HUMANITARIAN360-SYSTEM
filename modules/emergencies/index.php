<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('emergencies', 'view');
page_start(['title' => 'Emergency Response', 'active' => 'emergencies', 'subtitle' => 'Disaster and incident cases, priorities and response progress.']);
render_crud('emergencies', ['add_label' => 'Report emergency']);
page_end(['js/crud.js', 'js/autoopen.js']);
