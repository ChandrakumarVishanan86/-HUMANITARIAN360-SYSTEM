<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('inventory', 'view');
page_start(['title' => 'Stock Movements', 'active' => 'movements', 'subtitle' => 'Stock-in, stock-out, distribution and allocation ledger.']);
render_crud('stock_movements', ['add_label' => 'Record movement']);
page_end(['js/crud.js', 'js/autoopen.js']);
