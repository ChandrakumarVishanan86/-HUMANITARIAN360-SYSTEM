<?php
declare(strict_types=1);
define('H360_API', true);
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$uid = user_id();
$action = (string) ($_GET['action'] ?? 'recent');
if ($action === 'recent') {
    $items = fetch_all('SELECT id, type, title, message, link, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 8', [$uid]);
    json_out(['ok' => true, 'items' => $items, 'unread' => (int) fetch_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$uid])]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'POST required.'], 405);
}
csrf_require();
switch ($action) {
    case 'read':
        q('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [(int) ($_GET['id'] ?? 0), $uid]);
        json_out(['ok' => true]);
    case 'read_all':
        q('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$uid]);
        json_out(['ok' => true]);
    case 'delete':
        q('DELETE FROM notifications WHERE id = ? AND user_id = ?', [(int) ($_GET['id'] ?? 0), $uid]);
        json_out(['ok' => true, 'message' => 'Notification removed.']);
    case 'clear':
        q('DELETE FROM notifications WHERE user_id = ? AND is_read = 1', [$uid]);
        json_out(['ok' => true, 'message' => 'Read notifications cleared.']);
}
json_out(['ok' => false, 'message' => 'Unknown action.'], 400);
