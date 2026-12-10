<?php
declare(strict_types=1);
define('H360_API', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/crud.php';

require_login();
$ent = crud_entity((string) ($_GET['entity'] ?? ''));
$action = (string) ($_GET['action'] ?? 'list');

require_perm($ent['perm'], 'view');

try {
    switch ($action) {
        case 'list':
            json_out(crud_list($ent, $_GET));

        case 'get':
            $id = (int) ($_GET['id'] ?? 0);
            $row = $id ? crud_row($ent, $id) : null;
            if (!$row) {
                json_out(['ok' => false, 'message' => 'Record not found.'], 404);
            }
            json_out(['ok' => true, 'row' => crud_mask_rows($ent, [$row])[0], 'masked' => crud_masked($ent)]);

        case 'save':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                json_out(['ok' => false, 'message' => 'POST required.'], 405);
            }
            csrf_require();
            crud_save($ent, $_POST);

        case 'delete':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                json_out(['ok' => false, 'message' => 'POST required.'], 405);
            }
            csrf_require();
            crud_delete($ent, $_POST);

        case 'export':
            crud_export($ent, $_GET);

        default:
            json_out(['ok' => false, 'message' => 'Unknown action.'], 400);
    }
} catch (Throwable $ex) {
    error_log('API crud error: ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    json_out(['ok' => false, 'message' => 'Unexpected server error. Please try again.'], 500);
}
