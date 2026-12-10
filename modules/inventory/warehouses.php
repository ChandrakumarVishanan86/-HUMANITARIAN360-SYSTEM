<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('inventory', 'view');
page_start(['title' => 'Warehouses', 'active' => 'warehouses', 'subtitle' => 'Storage locations and capacity.']);
render_crud('warehouses', ['add_label' => 'Add warehouse']);
page_end(['js/crud.js', 'js/autoopen.js']);
