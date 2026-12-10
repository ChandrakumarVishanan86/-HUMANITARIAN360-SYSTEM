<?php
/**
 * Entity definitions for the generic CRUD engine (includes/crud.php).
 * Each entity declares its SQL, list columns, form fields, filters, validation,
 * row-level scope and business hooks. The same definitions drive the UI (AJAX tables
 * and modal forms) and the server-side validation, so the two can never drift apart.
 */
declare(strict_types=1);

function opts(array $values): array
{
    $o = [];
    foreach ($values as $v) {
        $o[$v] = label($v);
    }
    return $o;
}

function fld(string $name, string $label, string $type = 'text', array $x = []): array
{
    return ['name' => $name, 'label' => $label, 'type' => $type] + $x;
}

function col(string $key, string $label, string $type = 'text', array $x = []): array
{
    return ['key' => $key, 'label' => $label, 'type' => $type] + $x;
}

/** Lookup (foreign-key picker) definitions. */
function lookup_defs(): array
{
    return [
        'regions'     => ['table' => 'regions', 'label' => 'name', 'order' => 'name'],
        'staff'       => ['table' => 'users', 'label' => "CONCAT(name, ' (', role, ')')", 'where' => "status = 'active' AND role IN ('admin','manager','staff')", 'order' => 'name'],
        'team_users'  => ['table' => 'users', 'label' => "CONCAT(name, ' (', role, ')')", 'where' => "status = 'active' AND role IN ('admin','manager','staff','volunteer')", 'order' => 'name'],
        'households'  => ['table' => 'households', 'label' => "CONCAT(code, ' — ', head_name)", 'order' => 'code'],
        'beneficiaries' => ['table' => 'beneficiaries', 'label' => "CONCAT(code, ' — ', full_name)", 'order' => 'full_name'],
        'projects'    => ['table' => 'projects', 'label' => "CONCAT(code, ' — ', name)", 'order' => 'name'],
        'emergencies' => ['table' => 'emergencies', 'label' => "CONCAT(code, ' — ', title)", 'order' => 'reported_on DESC'],
        'donors'      => ['table' => 'donors', 'label' => 'name', 'order' => 'name'],
        'categories'  => ['table' => 'donation_categories', 'label' => 'name', 'order' => 'name'],
        'campaigns'   => ['table' => 'campaigns', 'label' => 'name', 'order' => 'name'],
        'volunteers'  => ['table' => 'volunteers', 'label' => "CONCAT(code, ' — ', full_name)", 'order' => 'full_name'],
        'warehouses'  => ['table' => 'warehouses', 'label' => 'name', 'where' => "status = 'active'", 'order' => 'name'],
        'items'       => ['table' => 'inventory_items', 'label' => "CONCAT(sku, ' — ', name)", 'where' => "status = 'active'", 'order' => 'name'],
    ];
}

function lookup_options(string $name): array
{
    static $cache = [];
    if (isset($cache[$name])) {
        return $cache[$name];
    }
    $d = lookup_defs()[$name] ?? null;
    if (!$d) {
        return [];
    }
    $sql = "SELECT id, {$d['label']} AS label FROM {$d['table']}" . (!empty($d['where']) ? " WHERE {$d['where']}" : '') . " ORDER BY {$d['order']} LIMIT 3000";
    $out = [];
    foreach (fetch_all($sql) as $r) {
        $out[] = ['value' => (string) $r['id'], 'label' => (string) $r['label']];
    }
    return $cache[$name] = $out;
}

function lookup_exists(string $name, int $id): bool
{
    $d = lookup_defs()[$name] ?? null;
    if (!$d) {
        return false;
    }
    return (bool) fetch_val("SELECT 1 FROM {$d['table']} WHERE id = ?", [$id]);
}

/** "Own records only" scope for the volunteer and donor roles. */
function own_scope(string $role, string $sql): Closure
{
    return function (array $user) use ($role, $sql): ?array {
        return $user['role'] === $role ? [$sql, [$user['id']]] : null;
    };
}

function entities(): array
{
    static $E = null;
    if ($E !== null) {
        return $E;
    }
    $pct = ['min' => 0, 'max' => 100];
    $genders = opts(['male', 'female', 'other']);
    $prio = opts(['low', 'medium', 'high', 'critical']);

    $E = [];

    /* ============================================================ BENEFICIARIES */
    $E['beneficiaries'] = [
        'table' => 'beneficiaries', 'alias' => 'b', 'perm' => 'beneficiaries', 'label' => 'Beneficiary', 'plural' => 'Beneficiaries', 'title_field' => 'full_name',
        'select' => "b.*, r.name AS region_name, h.code AS household_code, TIMESTAMPDIFF(YEAR, b.date_of_birth, CURDATE()) AS age",
        'from' => 'beneficiaries b LEFT JOIN regions r ON r.id = b.region_id LEFT JOIN households h ON h.id = b.household_id',
        'search' => ['b.full_name', 'b.code', 'b.phone', 'b.national_id', 'b.address', 'h.code'],
        'order' => 'b.id DESC', 'creator' => 'registered_by',
        'filters' => [
            'status' => ['label' => 'Status', 'col' => 'b.status', 'options' => opts(['active', 'inactive', 'graduated'])],
            'region_id' => ['label' => 'Region', 'col' => 'b.region_id', 'lookup' => 'regions'],
            'vulnerability' => ['label' => 'Vulnerability', 'col' => 'b.vulnerability', 'options' => opts(['none', 'elderly', 'disabled', 'child_headed', 'widow', 'displaced', 'chronic_illness', 'other'])],
            'gender' => ['label' => 'Gender', 'col' => 'b.gender', 'options' => $genders],
        ],
        'columns' => [
            col('code', 'ID', 'link', ['sort' => 'b.code', 'href' => 'modules/beneficiaries/view.php?id={id}']),
            col('full_name', 'Name', 'primary', ['sort' => 'b.full_name', 'href' => 'modules/beneficiaries/view.php?id={id}', 'sub' => 'household_code']),
            col('gender', 'Gender', 'label'),
            col('age', 'Age', 'number', ['sort' => 'age']),
            col('region_name', 'Region', 'text', ['sort' => 'r.name']),
            col('phone', 'Phone', 'text', ['sensitive' => true, 'hide_mobile' => true]),
            col('vulnerability', 'Vulnerability', 'label', ['hide_mobile' => true]),
            col('status', 'Status', 'badge', ['sort' => 'b.status']),
            col('created_at', 'Registered', 'date', ['sort' => 'b.created_at', 'hide_mobile' => true]),
        ],
        'sensitive' => ['national_id' => ['admin', 'manager'], 'phone' => ['admin', 'manager', 'staff'], 'email' => ['admin', 'manager', 'staff'], 'address' => ['admin', 'manager', 'staff']],
        'row_links' => [['label' => 'View profile', 'icon' => 'person-vcard', 'href' => 'modules/beneficiaries/view.php?id={id}', 'module' => 'beneficiaries', 'action' => 'view']],
        'fields' => [
            fld('full_name', 'Full name', 'text', ['required' => true, 'maxlen' => 120]),
            fld('gender', 'Gender', 'select', ['required' => true, 'options' => $genders]),
            fld('date_of_birth', 'Date of birth', 'date'),
            fld('national_id', 'National ID', 'text', ['maxlen' => 30]),
            fld('marital_status', 'Marital status', 'select', ['options' => opts(['single', 'married', 'widowed', 'divorced', 'separated']), 'default' => 'single']),
            fld('occupation', 'Occupation', 'text', ['maxlen' => 100]),
            fld('phone', 'Phone', 'tel'),
            fld('email', 'Email', 'email', ['maxlen' => 190]),
            fld('region_id', 'Region', 'select', ['lookup' => 'regions']),
            fld('household_id', 'Household', 'select', ['lookup' => 'households']),
            fld('relation_to_head', 'Relation to household head', 'text', ['maxlen' => 40]),
            fld('vulnerability', 'Vulnerability category', 'select', ['options' => opts(['none', 'elderly', 'disabled', 'child_headed', 'widow', 'displaced', 'chronic_illness', 'other']), 'default' => 'none']),
            fld('address', 'Address', 'text', ['maxlen' => 255, 'col' => 12]),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['active', 'inactive', 'graduated']), 'default' => 'active']),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (!empty($d['date_of_birth']) && $d['date_of_birth'] > date('Y-m-d')) {
                $err['date_of_birth'] = 'Date of birth cannot be in the future.';
            }
            if (!$old) {
                $d['code'] = next_code('beneficiaries', 'code', 'BEN-', 5);
            }
        },
    ];

    $E['households'] = [
        'table' => 'households', 'alias' => 'h', 'perm' => 'beneficiaries', 'label' => 'Household', 'plural' => 'Households', 'title_field' => 'head_name',
        'select' => 'h.*, r.name AS region_name, (SELECT COUNT(*) FROM beneficiaries bb WHERE bb.household_id = h.id) AS registered_members',
        'from' => 'households h LEFT JOIN regions r ON r.id = h.region_id',
        'search' => ['h.code', 'h.head_name', 'h.address'], 'order' => 'h.id DESC',
        'filters' => [
            'region_id' => ['label' => 'Region', 'col' => 'h.region_id', 'lookup' => 'regions'],
            'housing_type' => ['label' => 'Housing', 'col' => 'h.housing_type', 'options' => opts(['owned', 'rented', 'temporary_shelter', 'damaged', 'homeless'])],
        ],
        'columns' => [
            col('code', 'Code', 'link', ['sort' => 'h.code']),
            col('head_name', 'Head of household', 'primary', ['sort' => 'h.head_name']),
            col('region_name', 'Region', 'text', ['sort' => 'r.name']),
            col('members_count', 'Members', 'number', ['sort' => 'h.members_count']),
            col('registered_members', 'Registered', 'number'),
            col('monthly_income', 'Monthly income', 'money', ['sort' => 'h.monthly_income', 'hide_mobile' => true]),
            col('housing_type', 'Housing', 'label', ['hide_mobile' => true]),
        ],
        'fields' => [
            fld('head_name', 'Head of household', 'text', ['required' => true, 'maxlen' => 120]),
            fld('region_id', 'Region', 'select', ['lookup' => 'regions']),
            fld('members_count', 'Household size', 'int', ['required' => true, 'min' => 1, 'max' => 40, 'default' => 1]),
            fld('monthly_income', 'Monthly income', 'number', ['min' => 0, 'default' => 0]),
            fld('housing_type', 'Housing type', 'select', ['required' => true, 'options' => opts(['owned', 'rented', 'temporary_shelter', 'damaged', 'homeless']), 'default' => 'owned']),
            fld('address', 'Address', 'text', ['maxlen' => 255]),
            fld('notes', 'Notes', 'textarea', ['col' => 12]),
        ],
        'sensitive' => ['address' => ['admin', 'manager', 'staff']],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (!$old) {
                $d['code'] = next_code('households', 'code', 'HH-', 5);
            }
        },
    ];

    $E['assessments'] = [
        'table' => 'assessments', 'alias' => 'a', 'perm' => 'beneficiaries', 'label' => 'Assessment', 'plural' => 'Assessments', 'title_field' => 'eligibility',
        'select' => 'a.*, u.name AS assessor_name',
        'from' => 'assessments a LEFT JOIN users u ON u.id = a.assessed_by',
        'search' => ['a.needs', 'a.notes'], 'order' => 'a.assessed_on DESC, a.id DESC', 'creator' => 'assessed_by',
        'parents' => ['beneficiary_id' => 'a.beneficiary_id'],
        'columns' => [
            col('assessed_on', 'Date', 'date', ['sort' => 'a.assessed_on']),
            col('score', 'Score', 'number', ['sort' => 'a.score']),
            col('eligibility', 'Eligibility', 'badge'),
            col('needs', 'Identified needs', 'text'),
            col('assessor_name', 'Assessed by', 'text', ['hide_mobile' => true]),
        ],
        'fields' => [
            fld('assessed_on', 'Assessment date', 'date', ['required' => true, 'default_today' => true]),
            fld('score', 'Vulnerability score (0-100)', 'int', ['required' => true, 'min' => 0, 'max' => 100]),
            fld('eligibility', 'Eligibility', 'select', ['required' => true, 'options' => opts(['eligible', 'ineligible', 'pending']), 'default' => 'pending']),
            fld('needs', 'Identified needs', 'text', ['maxlen' => 255]),
            fld('notes', 'Assessment notes', 'textarea', ['col' => 12]),
        ],
        'parent_fields' => ['beneficiary_id'],
    ];

    $E['assistance'] = [
        'table' => 'assistance', 'alias' => 'a', 'perm' => 'beneficiaries', 'label' => 'Assistance record', 'plural' => 'Assistance history', 'title_field' => 'assistance_type',
        'select' => 'a.*, b.full_name AS beneficiary_name, b.code AS beneficiary_code, p.name AS project_name, e.title AS emergency_title',
        'from' => 'assistance a JOIN beneficiaries b ON b.id = a.beneficiary_id LEFT JOIN projects p ON p.id = a.project_id LEFT JOIN emergencies e ON e.id = a.emergency_id',
        'search' => ['a.description', 'b.full_name', 'b.code', 'p.name'], 'order' => 'a.given_on DESC, a.id DESC', 'creator' => 'given_by',
        'parents' => ['beneficiary_id' => 'a.beneficiary_id', 'project_id' => 'a.project_id', 'emergency_id' => 'a.emergency_id'],
        'columns' => [
            col('given_on', 'Date', 'date', ['sort' => 'a.given_on']),
            col('beneficiary_name', 'Beneficiary', 'text', ['only_parent' => ['project_id', 'emergency_id']]),
            col('assistance_type', 'Type', 'badge'),
            col('description', 'Details', 'text'),
            col('project_name', 'Project', 'text', ['hide_mobile' => true, 'not_parent' => ['project_id']]),
            col('emergency_title', 'Emergency', 'text', ['hide_mobile' => true, 'not_parent' => ['emergency_id']]),
            col('value', 'Value', 'money', ['sort' => 'a.value']),
        ],
        'fields' => [
            fld('beneficiary_id', 'Beneficiary', 'select', ['required' => true, 'lookup' => 'beneficiaries']),
            fld('assistance_type', 'Type of assistance', 'select', ['required' => true, 'options' => opts(['food', 'cash', 'shelter', 'medical', 'education', 'water', 'livelihood', 'other'])]),
            fld('given_on', 'Date given', 'date', ['required' => true, 'default_today' => true]),
            fld('value', 'Estimated value', 'number', ['min' => 0, 'default' => 0]),
            fld('project_id', 'Project', 'select', ['lookup' => 'projects']),
            fld('emergency_id', 'Emergency', 'select', ['lookup' => 'emergencies']),
            fld('description', 'Details', 'text', ['maxlen' => 255, 'col' => 12]),
        ],
    ];

    /* ================================================================== PROJECTS */
    $E['projects'] = [
        'table' => 'projects', 'alias' => 'p', 'perm' => 'projects', 'label' => 'Project', 'plural' => 'Projects', 'title_field' => 'name',
        'select' => 'p.*, r.name AS region_name, m.name AS manager_name',
        'from' => 'projects p LEFT JOIN regions r ON r.id = p.region_id LEFT JOIN users m ON m.id = p.manager_id',
        'search' => ['p.name', 'p.code', 'p.description', 'm.name'], 'order' => 'p.id DESC', 'creator' => 'created_by',
        'filters' => [
            'status' => ['label' => 'Status', 'col' => 'p.status', 'options' => opts(['planning', 'active', 'on_hold', 'completed', 'cancelled'])],
            'region_id' => ['label' => 'Region', 'col' => 'p.region_id', 'lookup' => 'regions'],
            'manager_id' => ['label' => 'Manager', 'col' => 'p.manager_id', 'lookup' => 'staff'],
        ],
        'columns' => [
            col('code', 'Code', 'link', ['sort' => 'p.code', 'href' => 'modules/projects/view.php?id={id}']),
            col('name', 'Project', 'primary', ['sort' => 'p.name', 'href' => 'modules/projects/view.php?id={id}', 'sub' => 'region_name']),
            col('manager_name', 'Manager', 'text', ['sort' => 'm.name', 'hide_mobile' => true]),
            col('budget', 'Budget', 'money', ['sort' => 'p.budget']),
            col('progress', 'Progress', 'progress', ['sort' => 'p.progress']),
            col('status', 'Status', 'badge', ['sort' => 'p.status']),
            col('end_date', 'Ends', 'date', ['sort' => 'p.end_date', 'hide_mobile' => true]),
        ],
        'row_links' => [['label' => 'Open project', 'icon' => 'box-arrow-up-right', 'href' => 'modules/projects/view.php?id={id}', 'module' => 'projects', 'action' => 'view']],
        'fields' => [
            fld('name', 'Project name', 'text', ['required' => true, 'maxlen' => 150, 'col' => 12]),
            fld('region_id', 'Location (region)', 'select', ['lookup' => 'regions']),
            fld('manager_id', 'Project manager', 'select', ['lookup' => 'staff']),
            fld('budget', 'Budget', 'number', ['required' => true, 'min' => 0]),
            fld('spent', 'Amount spent', 'number', ['min' => 0, 'default' => 0]),
            fld('start_date', 'Start date', 'date', ['required' => true]),
            fld('end_date', 'End date', 'date'),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['planning', 'active', 'on_hold', 'completed', 'cancelled']), 'default' => 'planning']),
            fld('progress', 'Progress (%)', 'int', $pct + ['default' => 0]),
            fld('description', 'Description', 'textarea', ['col' => 12]),
            fld('objectives', 'Objectives', 'textarea', ['col' => 12]),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (!empty($d['end_date']) && !empty($d['start_date']) && $d['end_date'] < $d['start_date']) {
                $err['end_date'] = 'End date must be on or after the start date.';
            }
            if (($d['status'] ?? '') === 'completed') {
                $d['progress'] = 100;
            }
            if (!$old) {
                $d['code'] = next_code('projects', 'code', 'PRJ-', 4);
            }
        },
        'after_save' => function (int $id, array $d, ?array $old): void {
            $name = (string) ($d['name'] ?? '');
            if (!$old) {
                notify_roles(['admin', 'manager'], 'project', 'New project created', "{$name} has been created.", "modules/projects/view.php?id={$id}");
            }
            $mgr = (int) ($d['manager_id'] ?? 0);
            if ($mgr && $mgr !== user_id() && (!$old || (int) $old['manager_id'] !== $mgr)) {
                notify_user($mgr, 'project', 'You were assigned as project manager', "You now manage {$name}.", "modules/projects/view.php?id={$id}");
            }
        },
    ];

    $E['project_updates'] = [
        'table' => 'project_updates', 'alias' => 'pu', 'perm' => 'projects', 'label' => 'Progress update', 'plural' => 'Progress updates', 'title_field' => 'note',
        'select' => 'pu.*, u.name AS author_name', 'from' => 'project_updates pu LEFT JOIN users u ON u.id = pu.created_by',
        'search' => ['pu.note'], 'order' => 'pu.id DESC', 'creator' => 'created_by',
        'parents' => ['project_id' => 'pu.project_id'], 'parent_fields' => ['project_id'],
        'columns' => [
            col('created_at', 'Date', 'datetime'),
            col('progress', 'Progress', 'progress'),
            col('note', 'Update', 'text'),
            col('author_name', 'By', 'text', ['hide_mobile' => true]),
        ],
        'fields' => [
            fld('progress', 'Progress (%)', 'int', $pct + ['required' => true]),
            fld('note', 'What happened?', 'textarea', ['required' => true, 'maxlen' => 500, 'col' => 12]),
        ],
        'after_save' => function (int $id, array $d, ?array $old): void {
            $pid = (int) ($d['project_id'] ?? fetch_val('SELECT project_id FROM project_updates WHERE id = ?', [$id]));
            $latest = fetch_val('SELECT progress FROM project_updates WHERE project_id = ? ORDER BY id DESC LIMIT 1', [$pid]);
            if ($latest !== null) {
                q('UPDATE projects SET progress = ? WHERE id = ?', [(int) $latest, $pid]);
                if ((int) $latest >= 100) {
                    q("UPDATE projects SET status = 'completed' WHERE id = ? AND status IN ('planning','active')", [$pid]);
                } elseif ((int) $latest > 0) {
                    q("UPDATE projects SET status = 'active' WHERE id = ? AND status = 'planning'", [$pid]);
                }
            }
        },
    ];

    $E['events'] = [
        'table' => 'events', 'alias' => 'ev', 'perm' => 'events', 'label' => 'Event', 'plural' => 'Events', 'title_field' => 'title',
        'select' => 'ev.*, p.name AS project_name', 'from' => 'events ev LEFT JOIN projects p ON p.id = ev.project_id',
        'search' => ['ev.title', 'ev.location', 'ev.description', 'p.name'], 'order' => 'ev.event_date DESC', 'creator' => 'created_by',
        'date_filter' => ['col' => 'ev.event_date', 'label' => 'Event date'],
        'filters' => ['event_type' => ['label' => 'Type', 'col' => 'ev.event_type', 'options' => opts(['meeting', 'training', 'distribution', 'fundraiser', 'field_visit', 'other'])]],
        'columns' => [
            col('event_date', 'When', 'datetime', ['sort' => 'ev.event_date']),
            col('title', 'Event', 'primary', ['sort' => 'ev.title', 'sub' => 'project_name']),
            col('event_type', 'Type', 'badge'),
            col('location', 'Location', 'text', ['hide_mobile' => true]),
        ],
        'fields' => [
            fld('title', 'Title', 'text', ['required' => true, 'maxlen' => 150, 'col' => 12]),
            fld('event_type', 'Type', 'select', ['required' => true, 'options' => opts(['meeting', 'training', 'distribution', 'fundraiser', 'field_visit', 'other']), 'default' => 'meeting']),
            fld('event_date', 'Date & time', 'datetime', ['required' => true]),
            fld('location', 'Location', 'text', ['maxlen' => 200]),
            fld('project_id', 'Related project', 'select', ['lookup' => 'projects']),
            fld('description', 'Description', 'textarea', ['maxlen' => 500, 'col' => 12]),
        ],
    ];

    /* ============================================================== DONATIONS */
    $E['donors'] = [
        'table' => 'donors', 'alias' => 'dn', 'perm' => 'donors', 'label' => 'Donor', 'plural' => 'Donors', 'title_field' => 'name',
        'select' => "dn.*, COALESCE(t.total, 0) AS total_given, COALESCE(t.cnt, 0) AS donation_count",
        'from' => "donors dn LEFT JOIN (SELECT donor_id, SUM(amount) AS total, COUNT(*) AS cnt FROM donations WHERE status = 'received' GROUP BY donor_id) t ON t.donor_id = dn.id",
        'search' => ['dn.name', 'dn.email', 'dn.phone'], 'order' => 'dn.name',
        'scope' => own_scope('donor', 'dn.user_id = ?'),
        'filters' => ['donor_type' => ['label' => 'Type', 'col' => 'dn.donor_type', 'options' => opts(['individual', 'organization', 'corporate'])]],
        'columns' => [
            col('name', 'Donor', 'primary', ['sort' => 'dn.name', 'sub' => 'email']),
            col('donor_type', 'Type', 'label'),
            col('phone', 'Phone', 'text', ['hide_mobile' => true]),
            col('donation_count', 'Donations', 'number', ['sort' => 'donation_count']),
            col('total_given', 'Total given', 'money', ['sort' => 'total_given']),
        ],
        'fields' => [
            fld('name', 'Donor name', 'text', ['required' => true, 'maxlen' => 150]),
            fld('donor_type', 'Donor type', 'select', ['required' => true, 'options' => opts(['individual', 'organization', 'corporate']), 'default' => 'individual']),
            fld('email', 'Email', 'email', ['maxlen' => 190]),
            fld('phone', 'Phone', 'tel'),
            fld('address', 'Address', 'text', ['maxlen' => 255, 'col' => 12]),
        ],
    ];

    $E['donation_categories'] = [
        'table' => 'donation_categories', 'alias' => 'dc', 'perm' => 'donors', 'label' => 'Category', 'plural' => 'Donation categories', 'title_field' => 'name',
        'select' => 'dc.*, (SELECT COUNT(*) FROM donations x WHERE x.category_id = dc.id) AS usage_count',
        'from' => 'donation_categories dc', 'search' => ['dc.name', 'dc.description'], 'order' => 'dc.name',
        'columns' => [
            col('name', 'Category', 'primary', ['sort' => 'dc.name']),
            col('category_type', 'Type', 'badge'),
            col('description', 'Description', 'text', ['hide_mobile' => true]),
            col('usage_count', 'Donations', 'number'),
        ],
        'fields' => [
            fld('name', 'Category name', 'text', ['required' => true, 'maxlen' => 100]),
            fld('category_type', 'Type', 'select', ['required' => true, 'options' => ['cash' => 'Cash', 'in_kind' => 'In-kind (non-cash)'], 'default' => 'cash']),
            fld('description', 'Description', 'text', ['maxlen' => 255, 'col' => 12]),
        ],
    ];

    $E['campaigns'] = [
        'table' => 'campaigns', 'alias' => 'c', 'perm' => 'campaigns', 'label' => 'Campaign', 'plural' => 'Campaigns', 'title_field' => 'name',
        'select' => "c.*, p.name AS project_name, COALESCE(dd.raised, 0) AS raised, COALESCE(dd.cnt, 0) AS donation_count, COALESCE(ROUND(dd.raised / NULLIF(c.target_amount, 0) * 100), 0) AS pct",
        'from' => "campaigns c LEFT JOIN projects p ON p.id = c.project_id LEFT JOIN (SELECT campaign_id, SUM(amount) AS raised, COUNT(*) AS cnt FROM donations WHERE status = 'received' GROUP BY campaign_id) dd ON dd.campaign_id = c.id",
        'search' => ['c.name', 'c.objective', 'p.name'], 'order' => 'c.id DESC', 'creator' => 'created_by',
        'filters' => ['status' => ['label' => 'Status', 'col' => 'c.status', 'options' => opts(['draft', 'active', 'paused', 'completed', 'cancelled'])]],
        'columns' => [
            col('name', 'Campaign', 'primary', ['sort' => 'c.name', 'href' => 'modules/campaigns/view.php?id={id}', 'sub' => 'objective']),
            col('target_amount', 'Target', 'money', ['sort' => 'c.target_amount']),
            col('raised', 'Raised', 'money', ['sort' => 'raised']),
            col('pct', 'Progress', 'progress', ['sort' => 'pct']),
            col('status', 'Status', 'badge', ['sort' => 'c.status']),
            col('end_date', 'Ends', 'date', ['sort' => 'c.end_date', 'hide_mobile' => true]),
        ],
        'row_links' => [['label' => 'Open campaign', 'icon' => 'box-arrow-up-right', 'href' => 'modules/campaigns/view.php?id={id}', 'module' => 'campaigns', 'action' => 'view']],
        'fields' => [
            fld('name', 'Campaign name', 'text', ['required' => true, 'maxlen' => 150, 'col' => 12]),
            fld('objective', 'Objective', 'text', ['maxlen' => 255, 'col' => 12]),
            fld('target_amount', 'Target amount', 'number', ['required' => true, 'min' => 1]),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['draft', 'active', 'paused', 'completed', 'cancelled']), 'default' => 'draft']),
            fld('start_date', 'Start date', 'date', ['required' => true]),
            fld('end_date', 'End date', 'date'),
            fld('project_id', 'Funds project', 'select', ['lookup' => 'projects', 'col' => 12]),
            fld('description', 'Description', 'textarea', ['col' => 12]),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (!empty($d['end_date']) && !empty($d['start_date']) && $d['end_date'] < $d['start_date']) {
                $err['end_date'] = 'End date must be on or after the start date.';
            }
        },
        'after_save' => function (int $id, array $d, ?array $old): void {
            if (!$old) {
                notify_roles(['admin', 'manager'], 'campaign', 'New campaign created', ($d['name'] ?? 'A campaign') . ' was created.', "modules/campaigns/view.php?id={$id}");
            }
        },
    ];

    $E['donations'] = [
        'table' => 'donations', 'alias' => 'd', 'perm' => 'donations', 'label' => 'Donation', 'plural' => 'Donations', 'title_field' => 'receipt_no',
        'select' => 'd.*, dn.name AS donor_name, c.name AS campaign_name, dc.name AS category_name',
        'from' => 'donations d JOIN donors dn ON dn.id = d.donor_id LEFT JOIN campaigns c ON c.id = d.campaign_id JOIN donation_categories dc ON dc.id = d.category_id',
        'search' => ['d.receipt_no', 'dn.name', 'c.name', 'd.item_description'], 'order' => 'd.donated_on DESC, d.id DESC', 'creator' => 'recorded_by',
        'scope' => own_scope('donor', 'dn.user_id = ?'),
        'date_filter' => ['col' => 'd.donated_on', 'label' => 'Donation date'],
        'parents' => ['campaign_id' => 'd.campaign_id', 'donor_id' => 'd.donor_id'],
        'filters' => [
            'status' => ['label' => 'Status', 'col' => 'd.status', 'options' => opts(['pending', 'received', 'cancelled'])],
            'donation_type' => ['label' => 'Type', 'col' => 'd.donation_type', 'options' => ['cash' => 'Cash', 'in_kind' => 'In-kind']],
            'campaign_id' => ['label' => 'Campaign', 'col' => 'd.campaign_id', 'lookup' => 'campaigns'],
            'category_id' => ['label' => 'Category', 'col' => 'd.category_id', 'lookup' => 'categories'],
        ],
        'columns' => [
            col('receipt_no', 'Receipt', 'link', ['sort' => 'd.receipt_no', 'href' => 'modules/donations/receipt.php?id={id}']),
            col('donated_on', 'Date', 'date', ['sort' => 'd.donated_on']),
            col('donor_name', 'Donor', 'primary', ['sort' => 'dn.name', 'not_parent' => ['donor_id']]),
            col('campaign_name', 'Campaign', 'text', ['hide_mobile' => true, 'not_parent' => ['campaign_id']]),
            col('category_name', 'Category', 'text', ['hide_mobile' => true]),
            col('donation_type', 'Type', 'badge'),
            col('amount', 'Amount', 'money', ['sort' => 'd.amount']),
            col('status', 'Status', 'badge', ['sort' => 'd.status']),
        ],
        'row_links' => [['label' => 'Receipt', 'icon' => 'receipt', 'href' => 'modules/donations/receipt.php?id={id}', 'module' => 'donations', 'action' => 'view', 'target' => '_blank']],
        'fields' => [
            fld('donor_id', 'Donor', 'select', ['required' => true, 'lookup' => 'donors']),
            fld('donated_on', 'Donation date', 'date', ['required' => true, 'default_today' => true]),
            fld('category_id', 'Category', 'select', ['required' => true, 'lookup' => 'categories']),
            fld('campaign_id', 'Campaign', 'select', ['lookup' => 'campaigns']),
            fld('donation_type', 'Donation type', 'select', ['required' => true, 'options' => ['cash' => 'Cash', 'in_kind' => 'In-kind (non-cash)'], 'default' => 'cash']),
            fld('amount', 'Amount / estimated value', 'number', ['required' => true, 'min' => 0]),
            fld('payment_method', 'Payment method', 'select', ['required' => true, 'options' => opts(['cash', 'bank_transfer', 'cheque', 'card_offline', 'other']), 'default' => 'bank_transfer']),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['pending', 'received', 'cancelled']), 'default' => 'received']),
            fld('item_description', 'Item description (for in-kind gifts)', 'text', ['maxlen' => 255, 'col' => 12]),
            fld('notes', 'Notes', 'text', ['maxlen' => 500, 'col' => 12]),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (($d['donation_type'] ?? '') === 'cash' && (float) ($d['amount'] ?? 0) <= 0) {
                $err['amount'] = 'A cash donation needs an amount greater than zero.';
            }
            if (($d['donation_type'] ?? '') === 'in_kind' && trim((string) ($d['item_description'] ?? '')) === '') {
                $err['item_description'] = 'Describe the donated items.';
            }
            if (!empty($d['donated_on']) && $d['donated_on'] > date('Y-m-d', strtotime('+1 day'))) {
                $err['donated_on'] = 'Donation date cannot be in the future.';
            }
            if (!$old) {
                $d['receipt_no'] = next_code('donations', 'receipt_no', 'RCT-' . date('Y') . '-', 5);
            }
        },
        'after_save' => function (int $id, array $d, ?array $old): void {
            if ($old || ($d['status'] ?? '') === 'cancelled') {
                return;
            }
            $donor = fetch_one('SELECT name, user_id FROM donors WHERE id = ?', [$d['donor_id']]);
            $msg = ($donor['name'] ?? 'A donor') . ' donated ' . money($d['amount'] ?? 0) . ' (' . ($d['receipt_no'] ?? '') . ').';
            notify_roles(['admin', 'manager'], 'donation', 'New donation received', $msg, "modules/donations/receipt.php?id={$id}");
            if (!empty($donor['user_id']) && (int) $donor['user_id'] !== user_id()) {
                notify_user((int) $donor['user_id'], 'donation', 'Thank you for your donation', 'Your donation ' . ($d['receipt_no'] ?? '') . ' was recorded.', "modules/donations/receipt.php?id={$id}");
            }
        },
    ];

    /* ============================================================ VOLUNTEERS */
    $E['volunteers'] = [
        'table' => 'volunteers', 'alias' => 'v', 'perm' => 'volunteers', 'label' => 'Volunteer', 'plural' => 'Volunteers', 'title_field' => 'full_name',
        'select' => "v.*, r.name AS region_name, COALESCE(a.hrs, 0) AS total_hours",
        'from' => "volunteers v LEFT JOIN regions r ON r.id = v.region_id LEFT JOIN (SELECT volunteer_id, SUM(hours) AS hrs FROM attendance WHERE status <> 'absent' GROUP BY volunteer_id) a ON a.volunteer_id = v.id",
        'search' => ['v.full_name', 'v.code', 'v.skills', 'v.email', 'v.phone'], 'order' => 'v.id DESC',
        'scope' => own_scope('volunteer', 'v.user_id = ?'),
        'filters' => [
            'status' => ['label' => 'Status', 'col' => 'v.status', 'options' => opts(['active', 'inactive', 'on_leave'])],
            'availability' => ['label' => 'Availability', 'col' => 'v.availability', 'options' => opts(['weekdays', 'weekends', 'evenings', 'full_time', 'flexible'])],
            'region_id' => ['label' => 'Region', 'col' => 'v.region_id', 'lookup' => 'regions'],
        ],
        'columns' => [
            col('code', 'ID', 'link', ['sort' => 'v.code', 'href' => 'modules/volunteers/view.php?id={id}']),
            col('full_name', 'Volunteer', 'primary', ['sort' => 'v.full_name', 'href' => 'modules/volunteers/view.php?id={id}', 'sub' => 'skills']),
            col('region_name', 'Region', 'text', ['sort' => 'r.name', 'hide_mobile' => true]),
            col('availability', 'Availability', 'label', ['hide_mobile' => true]),
            col('total_hours', 'Hours', 'number', ['sort' => 'total_hours']),
            col('status', 'Status', 'badge', ['sort' => 'v.status']),
            col('joined_on', 'Joined', 'date', ['sort' => 'v.joined_on', 'hide_mobile' => true]),
        ],
        'sensitive' => ['phone' => ['admin', 'manager', 'staff'], 'email' => ['admin', 'manager', 'staff']],
        'row_links' => [['label' => 'View profile', 'icon' => 'person-vcard', 'href' => 'modules/volunteers/view.php?id={id}', 'module' => 'volunteers', 'action' => 'view']],
        'fields' => [
            fld('full_name', 'Full name', 'text', ['required' => true, 'maxlen' => 120]),
            fld('email', 'Email', 'email', ['maxlen' => 190]),
            fld('phone', 'Phone', 'tel'),
            fld('region_id', 'Region', 'select', ['lookup' => 'regions']),
            fld('availability', 'Availability', 'select', ['required' => true, 'options' => opts(['weekdays', 'weekends', 'evenings', 'full_time', 'flexible']), 'default' => 'flexible']),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['active', 'inactive', 'on_leave']), 'default' => 'active']),
            fld('joined_on', 'Joined on', 'date', ['required' => true, 'default_today' => true]),
            fld('skills', 'Skills', 'text', ['maxlen' => 255, 'help' => 'Comma separated, e.g. First aid, Logistics, Translation', 'col' => 12]),
            fld('experience', 'Experience', 'textarea', ['col' => 12]),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (!$old) {
                $d['code'] = next_code('volunteers', 'code', 'VOL-', 4);
            }
        },
    ];

    $E['volunteer_assignments'] = [
        'table' => 'volunteer_assignments', 'alias' => 'va', 'perm' => 'volunteers', 'label' => 'Assignment', 'plural' => 'Assignments', 'title_field' => 'role_title',
        'select' => 'va.*, v.full_name AS volunteer_name, v.code AS volunteer_code, p.name AS project_name, e.title AS emergency_title',
        'from' => 'volunteer_assignments va JOIN volunteers v ON v.id = va.volunteer_id LEFT JOIN projects p ON p.id = va.project_id LEFT JOIN emergencies e ON e.id = va.emergency_id',
        'search' => ['v.full_name', 'va.role_title', 'p.name', 'e.title'], 'order' => 'va.id DESC', 'creator' => 'assigned_by',
        'scope' => own_scope('volunteer', 'v.user_id = ?'),
        'parents' => ['volunteer_id' => 'va.volunteer_id', 'project_id' => 'va.project_id', 'emergency_id' => 'va.emergency_id'],
        'filters' => ['status' => ['label' => 'Status', 'col' => 'va.status', 'options' => opts(['assigned', 'active', 'completed', 'withdrawn'])]],
        'columns' => [
            col('volunteer_name', 'Volunteer', 'primary', ['not_parent' => ['volunteer_id'], 'href' => 'modules/volunteers/view.php?id={volunteer_id}']),
            col('role_title', 'Role', 'text'),
            col('project_name', 'Project', 'text', ['not_parent' => ['project_id'], 'hide_mobile' => true]),
            col('emergency_title', 'Emergency', 'text', ['not_parent' => ['emergency_id'], 'hide_mobile' => true]),
            col('start_date', 'Start', 'date', ['sort' => 'va.start_date', 'hide_mobile' => true]),
            col('end_date', 'End', 'date', ['hide_mobile' => true]),
            col('status', 'Status', 'badge'),
        ],
        'fields' => [
            fld('volunteer_id', 'Volunteer', 'select', ['required' => true, 'lookup' => 'volunteers']),
            fld('role_title', 'Role / duty', 'text', ['required' => true, 'maxlen' => 100]),
            fld('project_id', 'Project', 'select', ['lookup' => 'projects']),
            fld('emergency_id', 'Emergency', 'select', ['lookup' => 'emergencies']),
            fld('start_date', 'Start date', 'date', ['required' => true, 'default_today' => true]),
            fld('end_date', 'End date', 'date'),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['assigned', 'active', 'completed', 'withdrawn']), 'default' => 'assigned']),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (empty($d['project_id']) && empty($d['emergency_id'])) {
                $err['project_id'] = 'Choose a project or an emergency for this assignment.';
            }
            if (!empty($d['end_date']) && !empty($d['start_date']) && $d['end_date'] < $d['start_date']) {
                $err['end_date'] = 'End date must be on or after the start date.';
            }
        },
        'after_save' => function (int $id, array $d, ?array $old): void {
            if ($old) {
                return;
            }
            $vol = fetch_one('SELECT full_name, user_id FROM volunteers WHERE id = ?', [$d['volunteer_id']]);
            $where = !empty($d['project_id']) ? (string) fetch_val('SELECT name FROM projects WHERE id = ?', [$d['project_id']]) : (string) fetch_val('SELECT title FROM emergencies WHERE id = ?', [$d['emergency_id']]);
            $link = 'modules/volunteers/view.php?id=' . (int) $d['volunteer_id'];
            notify_roles(['admin', 'manager'], 'assignment', 'Volunteer assigned', ($vol['full_name'] ?? 'A volunteer') . " was assigned to {$where} as " . ($d['role_title'] ?? 'volunteer') . '.', $link);
            if (!empty($vol['user_id']) && (int) $vol['user_id'] !== user_id()) {
                notify_user((int) $vol['user_id'], 'assignment', 'New volunteer assignment', "You have been assigned to {$where} as " . ($d['role_title'] ?? 'volunteer') . '.', $link);
            }
        },
    ];

    $E['attendance'] = [
        'table' => 'attendance', 'alias' => 'att', 'perm' => 'volunteers', 'label' => 'Attendance record', 'plural' => 'Attendance', 'title_field' => 'work_date',
        'select' => 'att.*, v.full_name AS volunteer_name, p.name AS project_name',
        'from' => 'attendance att JOIN volunteers v ON v.id = att.volunteer_id LEFT JOIN projects p ON p.id = att.project_id',
        'search' => ['v.full_name', 'p.name', 'att.notes'], 'order' => 'att.work_date DESC, att.id DESC', 'creator' => 'recorded_by',
        'scope' => own_scope('volunteer', 'v.user_id = ?'),
        'date_filter' => ['col' => 'att.work_date', 'label' => 'Work date'],
        'parents' => ['volunteer_id' => 'att.volunteer_id', 'project_id' => 'att.project_id'],
        'columns' => [
            col('work_date', 'Date', 'date', ['sort' => 'att.work_date']),
            col('volunteer_name', 'Volunteer', 'text', ['not_parent' => ['volunteer_id']]),
            col('project_name', 'Project', 'text', ['not_parent' => ['project_id'], 'hide_mobile' => true]),
            col('hours', 'Hours', 'number', ['sort' => 'att.hours']),
            col('status', 'Status', 'badge'),
            col('notes', 'Notes', 'text', ['hide_mobile' => true]),
        ],
        'fields' => [
            fld('volunteer_id', 'Volunteer', 'select', ['required' => true, 'lookup' => 'volunteers']),
            fld('work_date', 'Date', 'date', ['required' => true, 'default_today' => true]),
            fld('project_id', 'Project', 'select', ['lookup' => 'projects']),
            fld('hours', 'Hours worked', 'number', ['required' => true, 'min' => 0, 'max' => 24, 'step' => '0.5']),
            fld('status', 'Attendance', 'select', ['required' => true, 'options' => opts(['present', 'late', 'absent']), 'default' => 'present']),
            fld('notes', 'Notes', 'text', ['maxlen' => 255]),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (!empty($d['work_date']) && $d['work_date'] > date('Y-m-d')) {
                $err['work_date'] = 'Attendance cannot be recorded for a future date.';
            }
            if (($d['status'] ?? '') === 'absent') {
                $d['hours'] = 0;
            }
        },
    ];

    /* ============================================================== INVENTORY */
    $E['warehouses'] = [
        'table' => 'warehouses', 'alias' => 'w', 'perm' => 'inventory', 'label' => 'Warehouse', 'plural' => 'Warehouses', 'title_field' => 'name',
        'select' => 'w.*, r.name AS region_name, COALESCE((SELECT SUM(quantity) FROM stock_levels s WHERE s.warehouse_id = w.id), 0) AS units_stored',
        'from' => 'warehouses w LEFT JOIN regions r ON r.id = w.region_id', 'search' => ['w.name', 'w.location', 'w.manager_name'], 'order' => 'w.name',
        'filters' => ['status' => ['label' => 'Status', 'col' => 'w.status', 'options' => opts(['active', 'inactive'])]],
        'columns' => [
            col('name', 'Warehouse', 'primary', ['sort' => 'w.name', 'sub' => 'location']),
            col('region_name', 'Region', 'text', ['hide_mobile' => true]),
            col('manager_name', 'Manager', 'text', ['hide_mobile' => true]),
            col('units_stored', 'Units stored', 'number', ['sort' => 'units_stored']),
            col('capacity_units', 'Capacity', 'number', ['sort' => 'w.capacity_units']),
            col('status', 'Status', 'badge'),
        ],
        'fields' => [
            fld('name', 'Warehouse name', 'text', ['required' => true, 'maxlen' => 120]),
            fld('region_id', 'Region', 'select', ['lookup' => 'regions']),
            fld('location', 'Address / location', 'text', ['maxlen' => 255, 'col' => 12]),
            fld('manager_name', 'Warehouse manager', 'text', ['maxlen' => 120]),
            fld('capacity_units', 'Capacity (units)', 'int', ['min' => 0, 'default' => 0]),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['active', 'inactive']), 'default' => 'active']),
        ],
    ];

    $E['inventory_items'] = [
        'table' => 'inventory_items', 'alias' => 'i', 'perm' => 'inventory', 'label' => 'Item', 'plural' => 'Inventory items', 'title_field' => 'name',
        'select' => 'i.*, COALESCE(s.qty, 0) AS on_hand, (COALESCE(s.qty, 0) <= i.reorder_level) AS is_low',
        'from' => 'inventory_items i LEFT JOIN (SELECT item_id, SUM(quantity) AS qty FROM stock_levels GROUP BY item_id) s ON s.item_id = i.id',
        'search' => ['i.sku', 'i.name', 'i.description'], 'order' => 'i.name',
        'filters' => [
            'category' => ['label' => 'Category', 'col' => 'i.category', 'options' => opts(['food', 'medical', 'shelter', 'water_sanitation', 'clothing', 'education', 'equipment', 'other'])],
            'status' => ['label' => 'Status', 'col' => 'i.status', 'options' => opts(['active', 'inactive'])],
            'low' => ['label' => 'Stock level', 'col' => '(COALESCE(s.qty, 0) <= i.reorder_level)', 'options' => ['1' => 'Low stock only', '0' => 'Healthy stock']],
        ],
        'columns' => [
            col('sku', 'SKU', 'link', ['sort' => 'i.sku', 'href' => 'modules/inventory/stock.php?id={id}']),
            col('name', 'Item', 'primary', ['sort' => 'i.name', 'href' => 'modules/inventory/stock.php?id={id}', 'sub' => 'category', 'sub_label' => true]),
            col('on_hand', 'On hand', 'stock', ['sort' => 'on_hand']),
            col('reorder_level', 'Reorder at', 'number', ['sort' => 'i.reorder_level', 'hide_mobile' => true]),
            col('unit_cost', 'Unit cost', 'money', ['sort' => 'i.unit_cost', 'hide_mobile' => true]),
            col('status', 'Status', 'badge'),
        ],
        'row_links' => [['label' => 'Stock & movements', 'icon' => 'boxes', 'href' => 'modules/inventory/stock.php?id={id}', 'module' => 'inventory', 'action' => 'view']],
        'fields' => [
            fld('name', 'Item name', 'text', ['required' => true, 'maxlen' => 150, 'col' => 12]),
            fld('category', 'Category', 'select', ['required' => true, 'options' => opts(['food', 'medical', 'shelter', 'water_sanitation', 'clothing', 'education', 'equipment', 'other']), 'default' => 'other']),
            fld('unit', 'Unit of measure', 'text', ['required' => true, 'maxlen' => 20, 'default' => 'pcs']),
            fld('reorder_level', 'Low-stock threshold', 'int', ['required' => true, 'min' => 0]),
            fld('unit_cost', 'Unit cost', 'number', ['min' => 0, 'default' => 0]),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['active', 'inactive']), 'default' => 'active']),
            fld('description', 'Description', 'text', ['maxlen' => 255, 'col' => 12]),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (!$old) {
                $d['sku'] = next_code('inventory_items', 'sku', 'SKU-', 4);
            }
        },
    ];

    $E['stock_movements'] = [
        'table' => 'stock_movements', 'alias' => 'sm', 'perm' => 'inventory', 'label' => 'Stock movement', 'plural' => 'Stock movements', 'title_field' => 'movement_type',
        'select' => 'sm.*, i.name AS item_name, i.sku, i.unit, w.name AS warehouse_name, p.name AS project_name, e.title AS emergency_title, u.name AS user_name',
        'from' => 'stock_movements sm JOIN inventory_items i ON i.id = sm.item_id JOIN warehouses w ON w.id = sm.warehouse_id LEFT JOIN projects p ON p.id = sm.project_id LEFT JOIN emergencies e ON e.id = sm.emergency_id LEFT JOIN users u ON u.id = sm.created_by',
        'search' => ['i.name', 'i.sku', 'sm.reference', 'w.name', 'sm.notes'], 'order' => 'sm.moved_on DESC, sm.id DESC', 'creator' => 'created_by',
        'immutable' => true, 'date_filter' => ['col' => 'sm.moved_on', 'label' => 'Movement date'],
        'parents' => ['item_id' => 'sm.item_id', 'project_id' => 'sm.project_id', 'emergency_id' => 'sm.emergency_id', 'warehouse_id' => 'sm.warehouse_id'],
        'filters' => [
            'movement_type' => ['label' => 'Type', 'col' => 'sm.movement_type', 'options' => ['in' => 'Stock in', 'out' => 'Stock out', 'distribution' => 'Distribution', 'allocation' => 'Allocation']],
            'item_id' => ['label' => 'Item', 'col' => 'sm.item_id', 'lookup' => 'items'],
            'warehouse_id' => ['label' => 'Warehouse', 'col' => 'sm.warehouse_id', 'lookup' => 'warehouses'],
        ],
        'columns' => [
            col('moved_on', 'Date', 'date', ['sort' => 'sm.moved_on']),
            col('item_name', 'Item', 'primary', ['sort' => 'i.name', 'sub' => 'sku', 'not_parent' => ['item_id']]),
            col('movement_type', 'Type', 'badge'),
            col('quantity', 'Qty', 'number', ['sort' => 'sm.quantity']),
            col('warehouse_name', 'Warehouse', 'text', ['hide_mobile' => true, 'not_parent' => ['warehouse_id']]),
            col('project_name', 'Project', 'text', ['hide_mobile' => true, 'not_parent' => ['project_id']]),
            col('emergency_title', 'Emergency', 'text', ['hide_mobile' => true, 'not_parent' => ['emergency_id']]),
            col('reference', 'Ref.', 'text', ['hide_mobile' => true]),
        ],
        'fields' => [
            fld('item_id', 'Item', 'select', ['required' => true, 'lookup' => 'items']),
            fld('warehouse_id', 'Warehouse', 'select', ['required' => true, 'lookup' => 'warehouses']),
            fld('movement_type', 'Movement type', 'select', ['required' => true, 'options' => ['in' => 'Stock in (receive)', 'out' => 'Stock out', 'distribution' => 'Distribution to beneficiaries', 'allocation' => 'Allocation to project/emergency'], 'default' => 'in']),
            fld('quantity', 'Quantity', 'int', ['required' => true, 'min' => 1, 'max' => 10000000]),
            fld('moved_on', 'Date', 'date', ['required' => true, 'default_today' => true]),
            fld('reference', 'Reference / waybill', 'text', ['maxlen' => 60]),
            fld('project_id', 'Project', 'select', ['lookup' => 'projects']),
            fld('emergency_id', 'Emergency', 'select', ['lookup' => 'emergencies']),
            fld('beneficiary_id', 'Beneficiary (distribution)', 'select', ['lookup' => 'beneficiaries']),
            fld('notes', 'Notes', 'text', ['maxlen' => 255, 'col' => 12]),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (!empty($d['moved_on']) && $d['moved_on'] > date('Y-m-d')) {
                $err['moved_on'] = 'Movement date cannot be in the future.';
            }
            if (($d['movement_type'] ?? '') === 'allocation' && empty($d['project_id']) && empty($d['emergency_id'])) {
                $err['project_id'] = 'Choose the project or emergency receiving the allocation.';
            }
        },
        'custom_insert' => 'stock_move_insert',
    ];

    /* ============================================================ EMERGENCIES */
    $E['emergencies'] = [
        'table' => 'emergencies', 'alias' => 'e', 'perm' => 'emergencies', 'label' => 'Emergency case', 'plural' => 'Emergency cases', 'title_field' => 'title',
        'select' => "e.*, r.name AS region_name, l.name AS lead_name, (SELECT COUNT(*) FROM emergency_requests q WHERE q.emergency_id = e.id AND q.status IN ('open','in_progress')) AS open_requests",
        'from' => 'emergencies e LEFT JOIN regions r ON r.id = e.region_id LEFT JOIN users l ON l.id = e.lead_id',
        'search' => ['e.title', 'e.code', 'e.affected_area', 'r.name'], 'order' => "FIELD(e.priority,'critical','high','medium','low'), e.id DESC", 'creator' => 'created_by',
        'filters' => [
            'priority' => ['label' => 'Priority', 'col' => 'e.priority', 'options' => $prio],
            'status' => ['label' => 'Status', 'col' => 'e.status', 'options' => opts(['reported', 'responding', 'stabilized', 'resolved', 'closed'])],
            'emergency_type' => ['label' => 'Type', 'col' => 'e.emergency_type', 'options' => opts(['flood', 'landslide', 'drought', 'cyclone', 'fire', 'epidemic', 'conflict', 'other'])],
            'region_id' => ['label' => 'Region', 'col' => 'e.region_id', 'lookup' => 'regions'],
        ],
        'columns' => [
            col('code', 'Code', 'link', ['sort' => 'e.code', 'href' => 'modules/emergencies/view.php?id={id}']),
            col('title', 'Emergency', 'primary', ['sort' => 'e.title', 'href' => 'modules/emergencies/view.php?id={id}', 'sub' => 'region_name']),
            col('emergency_type', 'Type', 'label', ['hide_mobile' => true]),
            col('priority', 'Priority', 'badge', ['sort' => 'e.priority']),
            col('affected_people', 'Affected', 'number', ['sort' => 'e.affected_people']),
            col('open_requests', 'Open requests', 'number', ['hide_mobile' => true]),
            col('progress', 'Response', 'progress', ['sort' => 'e.progress']),
            col('status', 'Status', 'badge', ['sort' => 'e.status']),
        ],
        'row_links' => [['label' => 'Open case', 'icon' => 'box-arrow-up-right', 'href' => 'modules/emergencies/view.php?id={id}', 'module' => 'emergencies', 'action' => 'view']],
        'fields' => [
            fld('title', 'Incident title', 'text', ['required' => true, 'maxlen' => 150, 'col' => 12]),
            fld('emergency_type', 'Disaster / incident type', 'select', ['required' => true, 'options' => opts(['flood', 'landslide', 'drought', 'cyclone', 'fire', 'epidemic', 'conflict', 'other'])]),
            fld('priority', 'Priority level', 'select', ['required' => true, 'options' => $prio, 'default' => 'medium']),
            fld('region_id', 'Region', 'select', ['lookup' => 'regions']),
            fld('reported_on', 'Reported on', 'date', ['required' => true, 'default_today' => true]),
            fld('affected_area', 'Affected area', 'text', ['maxlen' => 255, 'col' => 12]),
            fld('affected_people', 'Estimated people affected', 'int', ['min' => 0, 'default' => 0]),
            fld('lead_id', 'Response lead', 'select', ['lookup' => 'staff']),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['reported', 'responding', 'stabilized', 'resolved', 'closed']), 'default' => 'reported']),
            fld('progress', 'Response progress (%)', 'int', $pct + ['default' => 0]),
            fld('description', 'Description', 'textarea', ['col' => 12]),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            if (!empty($d['reported_on']) && $d['reported_on'] > date('Y-m-d')) {
                $err['reported_on'] = 'Reported date cannot be in the future.';
            }
            if (in_array($d['status'] ?? '', ['resolved', 'closed'], true)) {
                $d['progress'] = 100;
            }
            if (!$old) {
                $d['code'] = next_code('emergencies', 'code', 'EMG-', 4);
            }
        },
        'after_save' => function (int $id, array $d, ?array $old): void {
            $high = in_array($d['priority'] ?? '', ['high', 'critical'], true);
            $becameHigh = $high && (!$old || $old['priority'] !== $d['priority']);
            if (!$old || $becameHigh) {
                $roles = $high ? ['admin', 'manager', 'staff', 'volunteer'] : ['admin', 'manager', 'staff'];
                $prefix = $high ? strtoupper((string) $d['priority']) . ' EMERGENCY' : 'New emergency case';
                notify_roles($roles, 'emergency', "{$prefix}: " . ($d['title'] ?? ''), 'Priority ' . label($d['priority'] ?? '') . ' · ' . number_format((int) ($d['affected_people'] ?? 0)) . ' people affected.', "modules/emergencies/view.php?id={$id}");
            }
            $lead = (int) ($d['lead_id'] ?? 0);
            if ($lead && $lead !== user_id() && (!$old || (int) $old['lead_id'] !== $lead)) {
                notify_user($lead, 'emergency', 'You are the response lead', 'You were assigned to lead: ' . ($d['title'] ?? ''), "modules/emergencies/view.php?id={$id}");
            }
        },
    ];

    $E['emergency_requests'] = [
        'table' => 'emergency_requests', 'alias' => 'er', 'perm' => 'emergencies', 'label' => 'Assistance request', 'plural' => 'Assistance requests', 'title_field' => 'requester_name',
        'select' => 'er.*, b.code AS beneficiary_code', 'from' => 'emergency_requests er LEFT JOIN beneficiaries b ON b.id = er.beneficiary_id',
        'search' => ['er.requester_name', 'er.description'], 'order' => "FIELD(er.priority,'critical','high','medium','low'), er.id DESC", 'creator' => 'created_by',
        'parents' => ['emergency_id' => 'er.emergency_id'], 'parent_fields' => ['emergency_id'],
        'filters' => ['status' => ['label' => 'Status', 'col' => 'er.status', 'options' => opts(['open', 'in_progress', 'fulfilled', 'rejected'])]],
        'columns' => [
            col('requester_name', 'Requester', 'primary', ['sub' => 'beneficiary_code']),
            col('request_type', 'Need', 'label'),
            col('description', 'Details', 'text', ['hide_mobile' => true]),
            col('priority', 'Priority', 'badge'),
            col('status', 'Status', 'badge'),
            col('created_at', 'Logged', 'date', ['hide_mobile' => true]),
        ],
        'fields' => [
            fld('requester_name', 'Requester name', 'text', ['required' => true, 'maxlen' => 120]),
            fld('beneficiary_id', 'Registered beneficiary (optional)', 'select', ['lookup' => 'beneficiaries']),
            fld('request_type', 'Type of assistance needed', 'select', ['required' => true, 'options' => opts(['food', 'shelter', 'medical', 'water', 'rescue', 'other'])]),
            fld('priority', 'Priority', 'select', ['required' => true, 'options' => $prio, 'default' => 'medium']),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['open', 'in_progress', 'fulfilled', 'rejected']), 'default' => 'open']),
            fld('description', 'Details', 'textarea', ['maxlen' => 500, 'col' => 12]),
        ],
    ];

    $E['emergency_team'] = [
        'table' => 'emergency_team', 'alias' => 'et', 'perm' => 'emergencies', 'label' => 'Team member', 'plural' => 'Response team', 'title_field' => 'team_role',
        'select' => 'et.*, u.name AS member_name, u.role AS member_role', 'from' => 'emergency_team et JOIN users u ON u.id = et.user_id',
        'search' => ['u.name', 'et.team_role'], 'order' => 'et.id DESC',
        'parents' => ['emergency_id' => 'et.emergency_id'], 'parent_fields' => ['emergency_id'],
        'columns' => [
            col('member_name', 'Member', 'primary', ['sub' => 'member_role', 'sub_label' => true]),
            col('team_role', 'Team role', 'text'),
            col('assigned_on', 'Assigned', 'date'),
        ],
        'fields' => [
            fld('user_id', 'Team member', 'select', ['required' => true, 'lookup' => 'team_users']),
            fld('team_role', 'Role in response', 'text', ['required' => true, 'maxlen' => 80]),
            fld('assigned_on', 'Assigned on', 'date', ['required' => true, 'default_today' => true]),
        ],
        'after_save' => function (int $id, array $d, ?array $old): void {
            if ($old || (int) $d['user_id'] === user_id()) {
                return;
            }
            $title = (string) fetch_val('SELECT title FROM emergencies WHERE id = ?', [$d['emergency_id']]);
            notify_user((int) $d['user_id'], 'emergency', 'Added to an emergency response team', "You are now part of the response team for: {$title} (" . ($d['team_role'] ?? '') . ').', 'modules/emergencies/view.php?id=' . (int) $d['emergency_id']);
        },
    ];

    $E['emergency_updates'] = [
        'table' => 'emergency_updates', 'alias' => 'eu', 'perm' => 'emergencies', 'label' => 'Response update', 'plural' => 'Response progress', 'title_field' => 'note',
        'select' => 'eu.*, u.name AS author_name', 'from' => 'emergency_updates eu LEFT JOIN users u ON u.id = eu.created_by',
        'search' => ['eu.note'], 'order' => 'eu.id DESC', 'creator' => 'created_by',
        'parents' => ['emergency_id' => 'eu.emergency_id'], 'parent_fields' => ['emergency_id'],
        'columns' => [
            col('created_at', 'Date', 'datetime'),
            col('progress', 'Progress', 'progress'),
            col('note', 'Update', 'text'),
            col('author_name', 'By', 'text', ['hide_mobile' => true]),
        ],
        'fields' => [
            fld('progress', 'Response progress (%)', 'int', $pct + ['required' => true]),
            fld('note', 'Situation update', 'textarea', ['required' => true, 'maxlen' => 500, 'col' => 12]),
        ],
        'after_save' => function (int $id, array $d, ?array $old): void {
            $eid = (int) ($d['emergency_id'] ?? fetch_val('SELECT emergency_id FROM emergency_updates WHERE id = ?', [$id]));
            $latest = fetch_val('SELECT progress FROM emergency_updates WHERE emergency_id = ? ORDER BY id DESC LIMIT 1', [$eid]);
            if ($latest !== null) {
                q('UPDATE emergencies SET progress = ? WHERE id = ?', [(int) $latest, $eid]);
                if ((int) $latest >= 100) {
                    q("UPDATE emergencies SET status = 'resolved' WHERE id = ? AND status IN ('reported','responding','stabilized')", [$eid]);
                } elseif ((int) $latest > 0) {
                    q("UPDATE emergencies SET status = 'responding' WHERE id = ? AND status = 'reported'", [$eid]);
                }
            }
        },
    ];

    /* ================================================================== ADMIN */
    $E['users'] = [
        'table' => 'users', 'alias' => 'u', 'perm' => 'users', 'label' => 'User', 'plural' => 'Users', 'title_field' => 'name',
        'select' => 'u.id, u.name, u.email, u.role, u.phone, u.status, u.last_login_at, u.created_at',
        'from' => 'users u', 'search' => ['u.name', 'u.email', 'u.phone'], 'order' => 'u.id DESC',
        'filters' => [
            'role' => ['label' => 'Role', 'col' => 'u.role', 'options' => ROLES],
            'status' => ['label' => 'Status', 'col' => 'u.status', 'options' => opts(['active', 'inactive', 'pending'])],
        ],
        'columns' => [
            col('name', 'User', 'primary', ['sort' => 'u.name', 'sub' => 'email']),
            col('role', 'Role', 'badge', ['sort' => 'u.role']),
            col('phone', 'Phone', 'text', ['hide_mobile' => true]),
            col('status', 'Status', 'badge', ['sort' => 'u.status']),
            col('last_login_at', 'Last sign-in', 'datetime', ['sort' => 'u.last_login_at', 'hide_mobile' => true]),
        ],
        'fields' => [
            fld('name', 'Full name', 'text', ['required' => true, 'maxlen' => 120]),
            fld('email', 'Email address', 'email', ['required' => true, 'maxlen' => 190]),
            fld('role', 'Role', 'select', ['required' => true, 'options' => ROLES, 'default' => 'staff']),
            fld('status', 'Status', 'select', ['required' => true, 'options' => opts(['active', 'inactive', 'pending']), 'default' => 'active']),
            fld('phone', 'Phone', 'tel'),
            fld('password', 'Password', 'password', ['virtual' => true, 'help' => 'Required for new users. Leave blank to keep the current password.']),
        ],
        'before_save' => function (array &$d, ?array $old, array &$err): void {
            $d['email'] = strtolower($d['email']);
            $dupe = fetch_val('SELECT id FROM users WHERE email = ? AND id <> ?', [$d['email'], $old['id'] ?? 0]);
            if ($dupe) {
                $err['email'] = 'This email address is already registered.';
            }
            $pw = (string) ($d['password'] ?? '');
            if (!$old && $pw === '') {
                $err['password'] = 'A password is required for new users.';
            } elseif ($pw !== '') {
                if ($m = password_policy_error($pw)) {
                    $err['password'] = $m;
                } else {
                    $d['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
                }
            }
            unset($d['password']);
            if ($old && (int) $old['id'] === user_id()) {
                if ($d['role'] !== $old['role'] || $d['status'] !== 'active') {
                    $err['role'] = 'You cannot change your own role or deactivate your own account.';
                }
            }
            if ($old && $old['role'] === 'admin' && ($d['role'] !== 'admin' || $d['status'] !== 'active')) {
                $others = (int) fetch_val("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active' AND id <> ?", [$old['id']]);
                if ($others < 1) {
                    $err['role'] = 'At least one active administrator is required.';
                }
            }
        },
        'after_save' => function (int $id, array $d, ?array $old): void {
            ensure_role_profile($id);
        },
        'delete_guard' => function (array $row): ?string {
            if ((int) $row['id'] === user_id()) {
                return 'You cannot delete your own account.';
            }
            if ($row['role'] === 'admin' && (int) fetch_val("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active' AND id <> ?", [$row['id']]) < 1) {
                return 'You cannot delete the last administrator.';
            }
            return null;
        },
    ];

    $E['audit_logs'] = [
        'table' => 'audit_logs', 'alias' => 'a', 'perm' => 'audit', 'label' => 'Audit entry', 'plural' => 'Audit logs', 'readonly' => true,
        'select' => 'a.*, u.name AS user_name', 'from' => 'audit_logs a LEFT JOIN users u ON u.id = a.user_id',
        'search' => ['a.summary', 'u.name', 'a.entity', 'a.ip_address'], 'order' => 'a.id DESC', 'date_filter' => ['col' => 'a.created_at', 'label' => 'Date'],
        'filters' => [
            'action' => ['label' => 'Action', 'col' => 'a.action', 'options' => opts(['login', 'logout', 'view', 'create', 'update', 'delete', 'export', 'settings', 'password', 'register'])],
            'user_id' => ['label' => 'User', 'col' => 'a.user_id', 'lookup' => 'staff'],
        ],
        'columns' => [
            col('created_at', 'When', 'datetime', ['sort' => 'a.id']),
            col('user_name', 'User', 'text', ['sort' => 'u.name']),
            col('action', 'Action', 'badge'),
            col('entity', 'Entity', 'label', ['hide_mobile' => true]),
            col('summary', 'Details', 'text'),
            col('ip_address', 'IP', 'text', ['hide_mobile' => true]),
        ],
        'fields' => [],
    ];

    $E['login_history'] = [
        'table' => 'login_history', 'alias' => 'l', 'perm' => 'audit', 'label' => 'Login', 'plural' => 'Login history', 'readonly' => true,
        'select' => 'l.*, u.name AS user_name', 'from' => 'login_history l LEFT JOIN users u ON u.id = l.user_id',
        'search' => ['l.email', 'l.ip_address', 'u.name'], 'order' => 'l.id DESC', 'date_filter' => ['col' => 'l.created_at', 'label' => 'Date'],
        'filters' => ['success' => ['label' => 'Result', 'col' => 'l.success', 'options' => ['1' => 'Successful', '0' => 'Failed']]],
        'columns' => [
            col('created_at', 'When', 'datetime', ['sort' => 'l.id']),
            col('email', 'Email', 'primary', ['sub' => 'user_name']),
            col('success', 'Result', 'bool'),
            col('reason', 'Reason', 'label', ['hide_mobile' => true]),
            col('ip_address', 'IP address', 'text', ['hide_mobile' => true]),
            col('user_agent', 'Device', 'text', ['hide_mobile' => true, 'truncate' => 40]),
        ],
        'fields' => [],
    ];

    return $E;
}

/* ---------------------------------------------------------------- hooks */

/** Creates the donor / volunteer profile that backs a donor- or volunteer-role user account. */
function ensure_role_profile(int $userId): void
{
    $u = fetch_one('SELECT id, name, email, phone, role FROM users WHERE id = ?', [$userId]);
    if (!$u) {
        return;
    }
    if ($u['role'] === 'donor' && !fetch_val('SELECT 1 FROM donors WHERE user_id = ?', [$userId])) {
        $linked = fetch_one('SELECT id FROM donors WHERE user_id IS NULL AND email = ? LIMIT 1', [$u['email']]);
        if ($linked) {
            q('UPDATE donors SET user_id = ? WHERE id = ?', [$userId, $linked['id']]);
        } else {
            q("INSERT INTO donors (user_id, name, donor_type, email, phone) VALUES (?,?, 'individual', ?, ?)", [$userId, $u['name'], $u['email'], $u['phone']]);
        }
    }
    if ($u['role'] === 'volunteer' && !fetch_val('SELECT 1 FROM volunteers WHERE user_id = ?', [$userId])) {
        $linked = fetch_one('SELECT id FROM volunteers WHERE user_id IS NULL AND email = ? LIMIT 1', [$u['email']]);
        if ($linked) {
            q('UPDATE volunteers SET user_id = ? WHERE id = ?', [$userId, $linked['id']]);
        } else {
            q("INSERT INTO volunteers (user_id, code, full_name, email, phone, availability, status, joined_on) VALUES (?,?,?,?,?, 'flexible', 'active', CURDATE())",
                [$userId, next_code('volunteers', 'code', 'VOL-', 4), $u['name'], $u['email'], $u['phone']]);
        }
    }
}

/**
 * Records a stock movement and updates the per-warehouse stock level atomically.
 * Throws RuntimeException (shown to the user) if an outgoing movement exceeds available stock.
 */
function stock_move_insert(array $d): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $item = (int) $d['item_id'];
        $wh = (int) $d['warehouse_id'];
        $qty = (int) $d['quantity'];
        $isIn = $d['movement_type'] === 'in';

        q('INSERT IGNORE INTO stock_levels (item_id, warehouse_id, quantity) VALUES (?,?,0)', [$item, $wh]);
        $cur = (int) fetch_val('SELECT quantity FROM stock_levels WHERE item_id = ? AND warehouse_id = ? FOR UPDATE', [$item, $wh]);
        if (!$isIn && $qty > $cur) {
            throw new RuntimeException("Not enough stock in this warehouse. Available: {$cur}.");
        }
        q('UPDATE stock_levels SET quantity = quantity ' . ($isIn ? '+' : '-') . ' ? WHERE item_id = ? AND warehouse_id = ?', [$qty, $item, $wh]);

        $cols = ['item_id', 'warehouse_id', 'movement_type', 'quantity', 'moved_on', 'reference', 'notes', 'project_id', 'emergency_id', 'beneficiary_id', 'created_by'];
        $vals = [];
        foreach ($cols as $c) {
            $vals[] = $d[$c] ?? null;
        }
        q('INSERT INTO stock_movements (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', $vals);
        $id = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }

    // Low-stock alert (after commit so a failure here never rolls back the movement).
    if ($d['movement_type'] !== 'in') {
        $row = fetch_one('SELECT i.name, i.unit, i.reorder_level, COALESCE(SUM(s.quantity),0) AS qty FROM inventory_items i LEFT JOIN stock_levels s ON s.item_id = i.id WHERE i.id = ? GROUP BY i.id, i.name, i.unit, i.reorder_level', [$d['item_id']]);
        if ($row && (int) $row['qty'] <= (int) $row['reorder_level']) {
            notify_roles(['admin', 'manager', 'staff'], 'low_stock', 'Low stock: ' . $row['name'], 'Only ' . (int) $row['qty'] . ' ' . $row['unit'] . ' left (reorder level ' . (int) $row['reorder_level'] . ').', 'modules/inventory/stock.php?id=' . (int) $d['item_id'], false);
        }
    }
    return $id;
}
