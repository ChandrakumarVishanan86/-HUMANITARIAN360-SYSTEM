<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('events', 'view');
page_start(['title' => 'Events', 'active' => 'events', 'subtitle' => 'Meetings, trainings, distributions and fundraisers.']);
render_crud('events', []);
page_end(['js/crud.js', 'js/autoopen.js']);
