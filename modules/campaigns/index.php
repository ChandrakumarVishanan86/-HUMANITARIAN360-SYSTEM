<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('campaigns', 'view');
page_start(['title' => 'Campaigns', 'active' => 'campaigns', 'subtitle' => 'Fundraising campaigns, targets and progress.']);
render_crud('campaigns', ['add_label' => 'New campaign']);
page_end(['js/crud.js', 'js/autoopen.js']);
