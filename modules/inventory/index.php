<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('inventory', 'view');
page_start(['title' => 'Inventory', 'active' => 'inventory', 'subtitle' => 'Items, stock on hand and low-stock alerts.']);
render_crud('inventory_items', ['add_label' => 'Add item']);
page_end(['js/crud.js', 'js/autoopen.js']);
