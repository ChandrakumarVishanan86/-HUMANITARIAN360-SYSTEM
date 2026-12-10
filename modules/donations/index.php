<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('donations', 'view');
page_start(['title' => 'Donations', 'active' => 'donations', 'subtitle' => 'Cash and in-kind donations with printable receipts.']);
render_crud('donations', ['add_label' => 'Record donation']);
page_end(['js/crud.js', 'js/autoopen.js']);
