<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require_perm('donors', 'view');
page_start(['title' => 'Donation Categories', 'active' => 'categories', 'subtitle' => 'Categories used to classify cash and in-kind gifts.']);
render_crud('donation_categories', ['add_label' => 'Add category']);
page_end(['js/crud.js', 'js/autoopen.js']);
