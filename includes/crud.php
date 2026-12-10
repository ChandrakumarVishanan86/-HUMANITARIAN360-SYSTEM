<?php
/**
 * Generic, secure CRUD engine. Works from the entity definitions in entities.php.
 * All SQL identifiers come from those trusted definitions; all user values are bound parameters.
 */
declare(strict_types=1);

require_once __DIR__ . '/entities.php';

function crud_entity(string $name): array
{
    $all = entities();
    if (!isset($all[$name])) {
        if (defined('H360_API')) {
            json_out(['ok' => false, 'message' => 'Unknown resource.'], 404);
        }
        throw new InvalidArgumentException("Unknown entity {$name}");
    }
    return $all[$name] + ['name' => $name, 'pk' => 'id', 'fields' => [], 'filters' => [], 'columns' => [], 'parents' => []];
}

/** Fields the current user may not see (sensitive data protection). */
function crud_masked(array $ent): array
{
    $role = user_role();
    $out = [];
    foreach (($ent['sensitive'] ?? []) as $field => $roles) {
        if (!in_array($role, $roles, true)) {
            $out[] = $field;
        }
    }
    return $out;
}

function crud_parent(array $ent, array $req): array
{
    $p = $req['parent'] ?? [];
    $out = [];
    if (is_array($p)) {
        foreach ($p as $field => $id) {
            if (isset($ent['parents'][$field]) && is_scalar($id) && ctype_digit((string) $id) && (int) $id > 0) {
                $out[$field] = (int) $id;
            }
        }
    }
    return $out;
}

function crud_valid_date(string $s): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

/** Builds WHERE for list / export. Returns [whereSql, params]. */
function crud_where(array $ent, array $req): array
{
    $where = ['1=1'];
    $params = [];

    if (!empty($ent['scope']) && ($s = ($ent['scope'])(current_user())) !== null) {
        $where[] = '(' . $s[0] . ')';
        array_push($params, ...$s[1]);
    }
    foreach (crud_parent($ent, $req) as $field => $id) {
        $where[] = $ent['parents'][$field] . ' = ?';
        $params[] = $id;
    }
    $term = trim((string) ($req['q'] ?? ''));
    if ($term !== '' && !empty($ent['search'])) {
        foreach (array_slice(preg_split('/\s+/', mb_substr($term, 0, 80)) ?: [], 0, 5) as $word) {
            $like = '%' . addcslashes($word, '%_\\') . '%';
            $parts = [];
            foreach ($ent['search'] as $c) {
                $parts[] = "$c LIKE ?";
                $params[] = $like;
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
    }
    $filters = is_array($req['filter'] ?? null) ? $req['filter'] : [];
    foreach ($ent['filters'] as $key => $f) {
        $val = $filters[$key] ?? '';
        if (!is_scalar($val) || (string) $val === '') {
            continue;
        }
        $val = (string) $val;
        if (isset($f['options']) && array_key_exists($val, $f['options'])) {
            $where[] = $f['col'] . ' = ?';
            $params[] = $val;
        } elseif (isset($f['lookup']) && ctype_digit($val)) {
            $where[] = $f['col'] . ' = ?';
            $params[] = (int) $val;
        }
    }
    if (!empty($ent['date_filter'])) {
        $c = $ent['date_filter']['col'];
        $from = (string) ($req['from'] ?? '');
        $to = (string) ($req['to'] ?? '');
        if ($from !== '' && crud_valid_date($from)) {
            $where[] = "$c >= ?";
            $params[] = $from;
        }
        if ($to !== '' && crud_valid_date($to)) {
            $where[] = "$c < DATE_ADD(?, INTERVAL 1 DAY)";
            $params[] = $to;
        }
    }
    return [implode(' AND ', $where), $params];
}

function crud_order(array $ent, array $req): string
{
    $sort = (string) ($req['sort'] ?? '');
    $dir = strtolower((string) ($req['dir'] ?? '')) === 'asc' ? 'ASC' : 'DESC';
    foreach ($ent['columns'] as $c) {
        if (!empty($c['sort']) && $c['key'] === $sort) {
            return $c['sort'] . " $dir, {$ent['alias']}.id DESC";
        }
    }
    return $ent['order'] ?? ($ent['alias'] . '.id DESC');
}

function crud_mask_rows(array $ent, array $rows): array
{
    $masked = crud_masked($ent);
    if (!$masked) {
        return $rows;
    }
    foreach ($rows as &$r) {
        foreach ($masked as $m) {
            if (array_key_exists($m, $r)) {
                $r[$m] = ($r[$m] === null || $r[$m] === '') ? $r[$m] : '••••••';
            }
        }
    }
    return $rows;
}

function crud_list(array $ent, array $req): array
{
    [$where, $params] = crud_where($ent, $req);
    $per = max(5, min(100, (int) ($req['per_page'] ?? 15)));
    $page = max(1, (int) ($req['page'] ?? 1));
    $total = (int) fetch_val("SELECT COUNT(*) FROM {$ent['from']} WHERE $where", $params);
    $pages = max(1, (int) ceil($total / $per));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per;
    $rows = fetch_all("SELECT {$ent['select']} FROM {$ent['from']} WHERE $where ORDER BY " . crud_order($ent, $req) . " LIMIT $per OFFSET $offset", $params);
    return ['ok' => true, 'rows' => crud_mask_rows($ent, $rows), 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $per];
}

/** Single row (honours row-level scope). Raw, unmasked. */
function crud_row(array $ent, int $id): ?array
{
    $where = "{$ent['alias']}.id = ?";
    $params = [$id];
    if (!empty($ent['scope']) && ($s = ($ent['scope'])(current_user())) !== null) {
        $where .= ' AND (' . $s[0] . ')';
        array_push($params, ...$s[1]);
    }
    return fetch_one("SELECT {$ent['select']} FROM {$ent['from']} WHERE $where", $params);
}

function crud_validate(array $ent, array $in, ?array $old, array $skip, array &$errors): array
{
    $data = [];
    foreach ($ent['fields'] as $f) {
        $n = $f['name'];
        if (in_array($n, $skip, true)) {
            continue;
        }
        $raw = $in[$n] ?? null;
        $v = is_scalar($raw) ? trim(str_replace("\0", '', (string) $raw)) : '';
        $type = $f['type'];
        $lab = $f['label'];

        if ($v === '') {
            if (!empty($f['required']) && !($type === 'password' && $old)) {
                $errors[$n] = "$lab is required.";
                continue;
            }
            $data[$n] = $type === 'password' ? '' : (array_key_exists('default', $f) ? $f['default'] : null);
            continue;
        }
        switch ($type) {
            case 'text':
            case 'textarea':
                $max = $f['maxlen'] ?? ($type === 'textarea' ? 5000 : 255);
                if (mb_strlen($v) > $max) {
                    $errors[$n] = "$lab must be at most $max characters.";
                    continue 2;
                }
                break;
            case 'email':
                if (!filter_var($v, FILTER_VALIDATE_EMAIL) || mb_strlen($v) > ($f['maxlen'] ?? 190)) {
                    $errors[$n] = 'Enter a valid email address.';
                    continue 2;
                }
                break;
            case 'tel':
                if (!preg_match('/^[0-9+()\-\s.]{6,30}$/', $v)) {
                    $errors[$n] = 'Enter a valid phone number.';
                    continue 2;
                }
                break;
            case 'int':
                if (!preg_match('/^-?\d{1,12}$/', $v)) {
                    $errors[$n] = "$lab must be a whole number.";
                    continue 2;
                }
                if (isset($f['min']) && (int) $v < $f['min']) {
                    $errors[$n] = "$lab must be at least {$f['min']}.";
                    continue 2;
                }
                if (isset($f['max']) && (int) $v > $f['max']) {
                    $errors[$n] = "$lab must be at most {$f['max']}.";
                    continue 2;
                }
                $v = (int) $v;
                break;
            case 'number':
                if (!preg_match('/^-?\d{1,12}(\.\d{1,2})?$/', $v)) {
                    $errors[$n] = "$lab must be a number (up to 2 decimals).";
                    continue 2;
                }
                if (isset($f['min']) && (float) $v < $f['min']) {
                    $errors[$n] = "$lab must be at least {$f['min']}.";
                    continue 2;
                }
                if (isset($f['max']) && (float) $v > $f['max']) {
                    $errors[$n] = "$lab must be at most {$f['max']}.";
                    continue 2;
                }
                break;
            case 'date':
                if (!crud_valid_date($v)) {
                    $errors[$n] = "$lab must be a valid date.";
                    continue 2;
                }
                break;
            case 'datetime':
                $dt = DateTime::createFromFormat('Y-m-d\TH:i', $v) ?: DateTime::createFromFormat('Y-m-d H:i', $v) ?: DateTime::createFromFormat('Y-m-d H:i:s', $v);
                if (!$dt) {
                    $errors[$n] = "$lab must be a valid date and time.";
                    continue 2;
                }
                $v = $dt->format('Y-m-d H:i:00');
                break;
            case 'select':
                if (isset($f['lookup'])) {
                    if (!ctype_digit($v) || !lookup_exists($f['lookup'], (int) $v)) {
                        $errors[$n] = "Select a valid $lab.";
                        continue 2;
                    }
                    $v = (int) $v;
                } elseif (!array_key_exists($v, $f['options'] ?? [])) {
                    $errors[$n] = "Select a valid $lab.";
                    continue 2;
                }
                break;
            case 'password':
                break;
        }
        $data[$n] = $v;
    }
    return $data;
}

function crud_db_error(PDOException $ex, bool $delete = false): array
{
    $errno = (int) ($ex->errorInfo[1] ?? 0);
    if ($errno === 1062) {
        return [409, 'A record with the same unique value already exists.'];
    }
    if ($errno === 1451) {
        return [409, 'This record is used by other records and cannot be deleted. Set its status to inactive instead.'];
    }
    if ($errno === 1452) {
        return [422, 'A linked record no longer exists. Refresh the page and try again.'];
    }
    error_log('CRUD DB error: ' . $ex->getMessage());
    return [500, 'A database error occurred. Please try again.'];
}

function crud_save(array $ent, array $req): never
{
    if (!empty($ent['readonly'])) {
        json_out(['ok' => false, 'message' => 'This data is read-only.'], 403);
    }
    $id = isset($req['id']) && ctype_digit((string) $req['id']) ? (int) $req['id'] : 0;
    $isUpdate = $id > 0;
    $old = null;
    if ($isUpdate) {
        if (!empty($ent['immutable'])) {
            json_out(['ok' => false, 'message' => 'Ledger entries cannot be edited. Record a new movement instead.'], 403);
        }
        require_perm($ent['perm'], 'edit');
        $old = crud_row($ent, $id);
        if (!$old) {
            json_out(['ok' => false, 'message' => 'Record not found.'], 404);
        }
    } else {
        require_perm($ent['perm'], 'create');
    }

    $parent = crud_parent($ent, $req);
    foreach (($ent['parent_fields'] ?? []) as $pf) {
        if (!$isUpdate && empty($parent[$pf])) {
            json_out(['ok' => false, 'message' => 'Missing parent record.'], 422);
        }
    }
    $errors = [];
    $skip = array_merge(array_keys($parent), crud_masked($ent));
    $data = crud_validate($ent, $req, $old, $skip, $errors);

    // Masked fields are never overwritten by users who cannot see them.
    if (!$isUpdate) {
        foreach (crud_masked($ent) as $m) {
            $data[$m] = null;
        }
    }
    // Parent links (e.g. project_id on a nested table) must be visible to business-rule validation.
    foreach ($parent as $f => $pid) {
        $data[$f] = $pid;
    }
    if ($errors === [] && !empty($ent['before_save'])) {
        ($ent['before_save'])($data, $old, $errors);
    }
    if ($errors) {
        json_out(['ok' => false, 'message' => 'Please correct the highlighted fields.', 'errors' => $errors], 422);
    }

    if (!$isUpdate) {
        foreach ($parent as $f => $pid) {
            $data[$f] = $pid;
        }
        if (!empty($ent['creator'])) {
            $data[$ent['creator']] = user_id();
        }
    }

    try {
        if ($isUpdate) {
            $sets = [];
            $vals = [];
            foreach ($data as $col => $val) {
                if (isset($parent[$col])) {
                    continue;
                }
                $sets[] = "`$col` = ?";
                $vals[] = $val;
            }
            $vals[] = $id;
            if ($sets) {
                q("UPDATE `{$ent['table']}` SET " . implode(', ', $sets) . ' WHERE id = ?', $vals);
            }
        } elseif (!empty($ent['custom_insert'])) {
            $id = (int) call_user_func($ent['custom_insert'], $data);
        } else {
            $cols = array_keys($data);
            q("INSERT INTO `{$ent['table']}` (`" . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($data));
            $id = (int) db()->lastInsertId();
        }
    } catch (PDOException $ex) {
        // PDOException extends RuntimeException, so it must be caught first: never expose SQL details.
        [$code, $msg] = crud_db_error($ex);
        json_out(['ok' => false, 'message' => $msg], $code);
    } catch (RuntimeException $ex) {
        json_out(['ok' => false, 'message' => $ex->getMessage(), 'errors' => ['_form' => $ex->getMessage()]], 422);
    }

    if (!empty($ent['after_save'])) {
        try {
            ($ent['after_save'])($id, $data + $parent, $old);
        } catch (Throwable $ex) {
            error_log('after_save failed (' . $ent['name'] . '): ' . $ex->getMessage());
        }
    }
    $title = (string) ($data[$ent['title_field'] ?? ''] ?? $data['code'] ?? $data['receipt_no'] ?? $data['sku'] ?? '');
    audit($isUpdate ? 'update' : 'create', $ent['table'], $id, ($isUpdate ? 'Updated ' : 'Created ') . strtolower($ent['label']) . " #{$id}" . ($title !== '' ? ": {$title}" : ''));

    json_out(['ok' => true, 'id' => $id, 'message' => $ent['label'] . ($isUpdate ? ' updated successfully.' : ' created successfully.')]);
}

function crud_delete(array $ent, array $req): never
{
    if (!empty($ent['readonly']) || !empty($ent['immutable'])) {
        json_out(['ok' => false, 'message' => 'This record cannot be deleted.'], 403);
    }
    require_perm($ent['perm'], 'delete');
    $id = isset($req['id']) && ctype_digit((string) $req['id']) ? (int) $req['id'] : 0;
    $row = $id ? crud_row($ent, $id) : null;
    if (!$row) {
        json_out(['ok' => false, 'message' => 'Record not found.'], 404);
    }
    if (!empty($ent['delete_guard']) && ($msg = ($ent['delete_guard'])($row))) {
        json_out(['ok' => false, 'message' => $msg], 409);
    }
    try {
        q("DELETE FROM `{$ent['table']}` WHERE id = ?", [$id]);
    } catch (PDOException $ex) {
        [$code, $msg] = crud_db_error($ex, true);
        json_out(['ok' => false, 'message' => $msg], $code);
    }
    $title = (string) ($row[$ent['title_field'] ?? ''] ?? $row['code'] ?? '');
    audit('delete', $ent['table'], $id, 'Deleted ' . strtolower($ent['label']) . " #{$id}" . ($title !== '' ? ": {$title}" : ''));
    json_out(['ok' => true, 'message' => $ent['label'] . ' deleted.']);
}

function csv_cell(mixed $v): string
{
    $s = (string) ($v ?? '');
    return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
}

function crud_export(array $ent, array $req): never
{
    [$where, $params] = crud_where($ent, $req);
    $rows = crud_mask_rows($ent, fetch_all("SELECT {$ent['select']} FROM {$ent['from']} WHERE $where ORDER BY " . crud_order($ent, $req) . ' LIMIT 10000', $params));
    $parent = crud_parent($ent, $req);
    $cols = array_values(array_filter($ent['columns'], fn($c) => !array_intersect($parent ? array_keys($parent) : [], $c['not_parent'] ?? [])));
    $fname = preg_replace('/[^a-z0-9_]/i', '_', $ent['name']) . '_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_map(fn($c) => $c['label'], $cols));
    foreach ($rows as $r) {
        $line = [];
        foreach ($cols as $c) {
            $v = $r[$c['key']] ?? '';
            $line[] = csv_cell(match ($c['type']) {
                'bool' => $v ? 'Yes' : 'No',
                'badge', 'label' => label((string) $v),
                'stock' => $v,
                default => $v,
            });
        }
        fputcsv($out, $line);
    }
    fclose($out);
    audit('export', $ent['table'], null, 'Exported ' . strtolower($ent['plural']) . ' to CSV (' . count($rows) . ' rows)');
    exit;
}

/* --------------------------------------------------------------- UI config */

function crud_pairs(array $options): array
{
    $out = [];
    foreach ($options as $k => $v) {
        $out[] = ['value' => (string) $k, 'label' => (string) $v];
    }
    return $out;
}

function crud_config(string $name, array $opts = []): array
{
    $ent = crud_entity($name);
    $parent = $opts['parent'] ?? null;      // ['field' => 'beneficiary_id', 'id' => 5]
    $pf = $parent['field'] ?? null;
    $ro = !empty($ent['readonly']);

    $cols = [];
    foreach ($ent['columns'] as $c) {
        if ($pf && in_array($pf, $c['not_parent'] ?? [], true)) {
            continue;
        }
        if (!empty($c['only_parent']) && !in_array($pf, $c['only_parent'], true)) {
            continue;
        }
        $cols[] = [
            'key' => $c['key'], 'label' => $c['label'], 'type' => $c['type'], 'sort' => !empty($c['sort']),
            'href' => $c['href'] ?? null, 'sub' => $c['sub'] ?? null, 'sub_label' => !empty($c['sub_label']),
            'hide_mobile' => !empty($c['hide_mobile']), 'truncate' => $c['truncate'] ?? null,
        ];
    }

    $masked = crud_masked($ent);
    $fields = [];
    // Form fields (and the lookup data behind them) are only sent to users who can create or edit.
    $canForm = !$ro && (can($ent['perm'], 'create') || (can($ent['perm'], 'edit') && empty($ent['immutable'])));
    foreach ($canForm ? $ent['fields'] : [] as $f) {
        if ($pf && $f['name'] === $pf) {
            continue;
        }
        $x = ['name' => $f['name'], 'label' => $f['label'], 'type' => $f['type'], 'required' => !empty($f['required']),
            'col' => $f['col'] ?? ($f['type'] === 'textarea' ? 12 : 6), 'help' => $f['help'] ?? null, 'maxlen' => $f['maxlen'] ?? null,
            'min' => $f['min'] ?? null, 'max' => $f['max'] ?? null, 'step' => $f['step'] ?? null, 'default' => $f['default'] ?? null,
            'default_today' => !empty($f['default_today']), 'masked' => in_array($f['name'], $masked, true)];
        if (isset($f['lookup'])) {
            $x['options'] = lookup_options($f['lookup']);
            $x['lookup'] = true;
        } elseif (isset($f['options'])) {
            $x['options'] = crud_pairs($f['options']);
        }
        $fields[] = $x;
    }

    $filters = [];
    foreach ($ent['filters'] as $key => $f) {
        if ($pf && $key === $pf) {
            continue;
        }
        $filters[] = ['key' => $key, 'label' => $f['label'], 'options' => isset($f['lookup']) ? lookup_options($f['lookup']) : crud_pairs($f['options'])];
    }

    $links = [];
    foreach (($ent['row_links'] ?? []) as $l) {
        if (can($l['module'], $l['action'])) {
            $links[] = ['label' => $l['label'], 'icon' => $l['icon'], 'href' => $l['href'], 'target' => $l['target'] ?? null];
        }
    }

    $perm = $ent['perm'];
    return [
        'entity' => $name, 'label' => $ent['label'], 'plural' => $ent['plural'], 'columns' => $cols, 'fields' => $fields, 'filters' => $filters,
        'links' => $links, 'parent' => $parent, 'date_filter' => $ent['date_filter']['label'] ?? null,
        'can' => [
            'create' => !$ro && can($perm, 'create') && ($opts['allow_create'] ?? true),
            'edit' => !$ro && empty($ent['immutable']) && can($perm, 'edit'),
            'delete' => !$ro && empty($ent['immutable']) && can($perm, 'delete'),
            'export' => ($opts['export'] ?? true) && can($perm, 'view'),
        ],
        'per_page' => $opts['per_page'] ?? 15, 'compact' => !empty($opts['compact']),
        'add_label' => $opts['add_label'] ?? ('Add ' . strtolower($ent['label'])),
        'empty_title' => $opts['empty_title'] ?? ('No ' . strtolower($ent['plural']) . ' yet'),
        'empty_text' => $opts['empty_text'] ?? 'Records you add will appear here.',
        'prefill' => $opts['prefill'] ?? new stdClass(),
        'default_sort' => $opts['sort'] ?? null,
    ];
}

/** Renders the AJAX table + modal form component. */
function render_crud(string $name, array $opts = []): void
{
    $cfg = crud_config($name, $opts);
    $id = 'crud-' . $name . '-' . bin2hex(random_bytes(3));
    echo '<div class="crud" data-crud="' . e($id) . '"><script type="application/json" id="' . e($id) . '">'
        . json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR)
        . '</script></div>';
}
