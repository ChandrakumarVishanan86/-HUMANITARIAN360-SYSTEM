<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('beneficiaries', 'view');
page_start(['title' => 'Households', 'active' => 'households', 'subtitle' => 'Family and household information linked to beneficiaries.']);
render_crud('households', ['add_label' => 'Add household']);
page_end(['js/crud.js', 'js/autoopen.js']);
