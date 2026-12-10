<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('volunteers', 'view');
page_start(['title' => 'Volunteers', 'active' => 'volunteers', 'subtitle' => 'Volunteer profiles, skills, availability and hours.']);
render_crud('volunteers', ['add_label' => 'Add volunteer']);
page_end(['js/crud.js', 'js/autoopen.js']);
