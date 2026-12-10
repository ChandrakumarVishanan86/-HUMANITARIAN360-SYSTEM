<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('beneficiaries', 'view');
page_start(['title' => 'Beneficiaries', 'active' => 'beneficiaries', 'subtitle' => 'Register and manage the people and families you serve.']);
render_crud('beneficiaries', ['add_label' => 'Register beneficiary']);
page_end(['js/crud.js', 'js/autoopen.js']);
