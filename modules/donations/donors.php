<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('donors', 'view');
page_start(['title' => 'Donors', 'active' => 'donors', 'subtitle' => 'Donor directory and giving history.']);
render_crud('donors', ['add_label' => 'Add donor']);
page_end(['js/crud.js', 'js/autoopen.js']);
