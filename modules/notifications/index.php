<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
$u = require_login();
$per = 15;
$page = max(1, (int) ($_GET['page'] ?? 1));
$only = ($_GET['filter'] ?? '') === 'unread';
$where = 'user_id = ?' . ($only ? ' AND is_read = 0' : '');
$total = (int) fetch_val("SELECT COUNT(*) FROM notifications WHERE $where", [$u['id']]);
$pages = max(1, (int) ceil($total / $per));
$page = min($page, $pages);
$rows = fetch_all("SELECT * FROM notifications WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), [$u['id']]);
page_start(['title' => 'Notifications', 'active' => 'notifications', 'subtitle' => 'Alerts about projects, donations, stock, volunteers and emergencies.',
    'actions' => '<button class="btn btn-light" id="n-readall"><i class="bi bi-check2-all"></i> Mark all read</button><button class="btn btn-light" id="n-clear"><i class="bi bi-trash3"></i> Clear read</button>']);
?>
<div class="tabs-h"><a href="?" class="tab-link<?= $only ? '' : ' on' ?>">All</a><a href="?filter=unread" class="tab-link<?= $only ? ' on' : '' ?>">Unread</a></div>
<div class="panel panel-flush" id="n-list">
<?php if (!$rows): ?><div class="empty-state"><div class="empty-icon"><i class="bi bi-bell-slash"></i></div><h3>No notifications</h3><p class="mb-0"><?= $only ? 'You have no unread notifications.' : 'You are all caught up.' ?></p></div><?php endif; ?>
<?php foreach ($rows as $n): ?>
  <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>" style="padding:.9rem 1.25rem" data-row="<?= (int) $n['id'] ?>">
    <div data-icon="<?= e($n['type']) ?>"></div>
    <div class="flex-grow-1"><a class="t text-reset" href="<?= e($n['link'] ? url($n['link']) : '#') ?>" data-nid="<?= (int) $n['id'] ?>"><?= e($n['title']) ?></a><div class="m"><?= e($n['message']) ?></div><div class="w"><?= e(fmt_date($n['created_at'], 'd M Y, H:i')) ?> · <?= e(label($n['type'])) ?></div></div>
    <button class="row-btn danger" data-del="<?= (int) $n['id'] ?>" title="Dismiss"><i class="bi bi-x-lg"></i></button>
  </div>
<?php endforeach; ?>
<?php if ($pages > 1): ?><div class="pager"><span>Page <?= $page ?> of <?= $pages ?></span><div class="pg"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="pg-link<?= $i === $page ? ' on' : '' ?>" href="?<?= $only ? 'filter=unread&' : '' ?>page=<?= $i ?>"><?= $i ?></a><?php endfor; ?></div></div><?php endif; ?>
</div>
<?php page_end(['js/notifications.js']);
