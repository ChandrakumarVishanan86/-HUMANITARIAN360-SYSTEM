<?php
/** Report definitions. Each returns ['columns'=>[[key,label,type]...], 'rows'=>[], 'summary'=>[label=>value]]. */
declare(strict_types=1);

function report_catalog(): array
{
    return [
        'beneficiaries' => ['Beneficiary report', 'people', 'beneficiaries', true, 'Registration date'],
        'projects' => ['Project report', 'kanban', 'projects', true, 'Project start date'],
        'donations' => ['Donation report', 'cash-coin', 'donations', true, 'Donation date'],
        'campaigns' => ['Campaign report', 'megaphone', 'campaigns', true, 'Campaign start date'],
        'volunteers' => ['Volunteer report', 'person-raised-hand', 'volunteers', true, 'Attendance date'],
        'inventory' => ['Inventory report', 'box-seam', 'inventory', false, ''],
        'emergencies' => ['Emergency report', 'exclamation-triangle', 'emergencies', true, 'Reported date'],
        'financial' => ['Financial summary', 'graph-up-arrow', 'donations', true, 'Donation date'],
    ];
}

function build_report(string $key, string $from, string $to): ?array
{
    $f = $from . ' 00:00:00';
    $t = $to . ' 23:59:59';
    switch ($key) {
        case 'beneficiaries':
            $rows = fetch_all("SELECT b.code, b.full_name, b.gender, TIMESTAMPDIFF(YEAR, b.date_of_birth, CURDATE()) AS age, COALESCE(r.name,'—') AS region, b.vulnerability, b.status, DATE(b.created_at) AS registered,
                COUNT(a.id) AS assists, COALESCE(SUM(a.value),0) AS assist_value
                FROM beneficiaries b LEFT JOIN regions r ON r.id = b.region_id LEFT JOIN assistance a ON a.beneficiary_id = b.id
                WHERE b.created_at BETWEEN ? AND ? GROUP BY b.id, b.code, b.full_name, b.gender, b.date_of_birth, r.name, b.vulnerability, b.status, b.created_at ORDER BY b.id", [$f, $t]);
            $byStatus = array_count_values(array_column($rows, 'status'));
            return ['columns' => [['code', 'ID', 'text'], ['full_name', 'Name', 'text'], ['gender', 'Gender', 'label'], ['age', 'Age', 'int'], ['region', 'Region', 'text'], ['vulnerability', 'Vulnerability', 'label'], ['status', 'Status', 'label'], ['registered', 'Registered', 'date'], ['assists', 'Assists', 'int'], ['assist_value', 'Assistance value', 'money']],
                'rows' => $rows, 'summary' => ['Beneficiaries' => number_format(count($rows)), 'Active' => number_format($byStatus['active'] ?? 0), 'Assistance value' => money(array_sum(array_column($rows, 'assist_value')))]];
        case 'projects':
            $rows = fetch_all("SELECT p.code, p.name, COALESCE(u.name,'—') AS manager, p.status, p.budget, p.spent, (p.budget - p.spent) AS remaining, p.progress, p.start_date, p.end_date
                FROM projects p LEFT JOIN users u ON u.id = p.manager_id WHERE p.start_date BETWEEN ? AND ? ORDER BY p.start_date DESC", [$from, $to]);
            return ['columns' => [['code', 'Code', 'text'], ['name', 'Project', 'text'], ['manager', 'Manager', 'text'], ['status', 'Status', 'label'], ['budget', 'Budget', 'money'], ['spent', 'Spent', 'money'], ['remaining', 'Remaining', 'money'], ['progress', 'Progress %', 'int'], ['start_date', 'Start', 'date'], ['end_date', 'End', 'date']],
                'rows' => $rows, 'summary' => ['Projects' => number_format(count($rows)), 'Total budget' => money(array_sum(array_column($rows, 'budget'))), 'Total spent' => money(array_sum(array_column($rows, 'spent')))]];
        case 'donations':
            $rows = fetch_all("SELECT d.receipt_no, d.donated_on, dn.name AS donor, dc.name AS category, COALESCE(c.name,'—') AS campaign, d.donation_type, d.amount, d.status
                FROM donations d JOIN donors dn ON dn.id = d.donor_id JOIN donation_categories dc ON dc.id = d.category_id LEFT JOIN campaigns c ON c.id = d.campaign_id
                WHERE d.donated_on BETWEEN ? AND ?" . (user_role() === 'donor' ? ' AND dn.user_id = ' . user_id() : '') . ' ORDER BY d.donated_on DESC, d.id DESC', [$from, $to]);
            $recv = array_filter($rows, fn($r) => $r['status'] === 'received');
            $cash = array_sum(array_map(fn($r) => $r['donation_type'] === 'cash' ? (float) $r['amount'] : 0, $recv));
            $kind = array_sum(array_map(fn($r) => $r['donation_type'] === 'in_kind' ? (float) $r['amount'] : 0, $recv));
            return ['columns' => [['receipt_no', 'Receipt', 'text'], ['donated_on', 'Date', 'date'], ['donor', 'Donor', 'text'], ['category', 'Category', 'text'], ['campaign', 'Campaign', 'text'], ['donation_type', 'Type', 'label'], ['amount', 'Amount', 'money'], ['status', 'Status', 'label']],
                'rows' => $rows, 'summary' => ['Donations' => number_format(count($rows)), 'Cash received' => money($cash), 'In-kind value' => money($kind)]];
        case 'campaigns':
            $rows = fetch_all("SELECT c.name, c.status, c.target_amount, COALESCE(SUM(CASE WHEN d.status='received' THEN d.amount END),0) AS raised,
                COALESCE(ROUND(SUM(CASE WHEN d.status='received' THEN d.amount END) / NULLIF(c.target_amount,0) * 100),0) AS pct, COUNT(DISTINCT CASE WHEN d.status='received' THEN d.donor_id END) AS donors, c.start_date, c.end_date
                FROM campaigns c LEFT JOIN donations d ON d.campaign_id = c.id WHERE c.start_date BETWEEN ? AND ? GROUP BY c.id, c.name, c.status, c.target_amount, c.start_date, c.end_date ORDER BY c.start_date DESC", [$from, $to]);
            return ['columns' => [['name', 'Campaign', 'text'], ['status', 'Status', 'label'], ['target_amount', 'Target', 'money'], ['raised', 'Raised', 'money'], ['pct', 'Achieved %', 'int'], ['donors', 'Donors', 'int'], ['start_date', 'Start', 'date'], ['end_date', 'End', 'date']],
                'rows' => $rows, 'summary' => ['Campaigns' => number_format(count($rows)), 'Total target' => money(array_sum(array_column($rows, 'target_amount'))), 'Total raised' => money(array_sum(array_column($rows, 'raised')))]];
        case 'volunteers':
            $rows = fetch_all("SELECT v.code, v.full_name, v.status, v.availability, COALESCE(r.name,'—') AS region, COUNT(a.id) AS days_logged, COALESCE(SUM(CASE WHEN a.status <> 'absent' THEN a.hours END),0) AS hours,
                (SELECT COUNT(*) FROM volunteer_assignments x WHERE x.volunteer_id = v.id) AS assignments
                FROM volunteers v LEFT JOIN regions r ON r.id = v.region_id LEFT JOIN attendance a ON a.volunteer_id = v.id AND a.work_date BETWEEN ? AND ? GROUP BY v.id, v.code, v.full_name, v.status, v.availability, r.name ORDER BY hours DESC", [$from, $to]);
            return ['columns' => [['code', 'ID', 'text'], ['full_name', 'Volunteer', 'text'], ['status', 'Status', 'label'], ['availability', 'Availability', 'label'], ['region', 'Region', 'text'], ['assignments', 'Assignments', 'int'], ['days_logged', 'Days logged', 'int'], ['hours', 'Hours', 'dec']],
                'rows' => $rows, 'summary' => ['Volunteers' => number_format(count($rows)), 'Total hours' => number_format(array_sum(array_column($rows, 'hours')), 1), 'Active' => number_format(count(array_filter($rows, fn($r) => $r['status'] === 'active')))]];
        case 'inventory':
            $rows = fetch_all("SELECT i.sku, i.name, i.category, i.unit, COALESCE(SUM(s.quantity),0) AS on_hand, i.reorder_level, IF(COALESCE(SUM(s.quantity),0) <= i.reorder_level, 'LOW', 'OK') AS stock_state, i.unit_cost, COALESCE(SUM(s.quantity),0) * i.unit_cost AS stock_value
                FROM inventory_items i LEFT JOIN stock_levels s ON s.item_id = i.id WHERE i.status = 'active' GROUP BY i.id, i.sku, i.name, i.category, i.unit, i.reorder_level, i.unit_cost ORDER BY stock_state DESC, i.name");
            return ['columns' => [['sku', 'SKU', 'text'], ['name', 'Item', 'text'], ['category', 'Category', 'label'], ['unit', 'Unit', 'text'], ['on_hand', 'On hand', 'int'], ['reorder_level', 'Reorder at', 'int'], ['stock_state', 'Stock', 'text'], ['unit_cost', 'Unit cost', 'money'], ['stock_value', 'Value', 'money']],
                'rows' => $rows, 'summary' => ['Items' => number_format(count($rows)), 'Low stock' => number_format(count(array_filter($rows, fn($r) => $r['stock_state'] === 'LOW'))), 'Stock value' => money(array_sum(array_column($rows, 'stock_value')))]];
        case 'emergencies':
            $rows = fetch_all("SELECT e.code, e.title, e.emergency_type, COALESCE(r.name,'—') AS region, e.priority, e.status, e.affected_people, e.progress, e.reported_on,
                (SELECT COUNT(*) FROM emergency_requests q WHERE q.emergency_id = e.id AND q.status IN ('open','in_progress')) AS open_requests
                FROM emergencies e LEFT JOIN regions r ON r.id = e.region_id WHERE e.reported_on BETWEEN ? AND ? ORDER BY e.reported_on DESC", [$from, $to]);
            return ['columns' => [['code', 'Code', 'text'], ['title', 'Emergency', 'text'], ['emergency_type', 'Type', 'label'], ['region', 'Region', 'text'], ['priority', 'Priority', 'label'], ['status', 'Status', 'label'], ['affected_people', 'Affected', 'int'], ['open_requests', 'Open req.', 'int'], ['progress', 'Progress %', 'int'], ['reported_on', 'Reported', 'date']],
                'rows' => $rows, 'summary' => ['Cases' => number_format(count($rows)), 'People affected' => number_format(array_sum(array_column($rows, 'affected_people'))), 'Open' => number_format(count(array_filter($rows, fn($r) => !in_array($r['status'], ['resolved', 'closed'], true))))]];
        case 'financial':
            $rows = fetch_all("SELECT DATE_FORMAT(donated_on,'%Y-%m') AS month, SUM(CASE WHEN donation_type='cash' THEN amount ELSE 0 END) AS cash, SUM(CASE WHEN donation_type='in_kind' THEN amount ELSE 0 END) AS in_kind, SUM(amount) AS total, COUNT(*) AS gifts
                FROM donations WHERE status='received' AND donated_on BETWEEN ? AND ? GROUP BY month ORDER BY month", [$from, $to]);
            $proj = fetch_one("SELECT COALESCE(SUM(budget),0) b, COALESCE(SUM(spent),0) s FROM projects WHERE status IN ('active','completed','on_hold')");
            return ['columns' => [['month', 'Month', 'text'], ['cash', 'Cash donations', 'money'], ['in_kind', 'In-kind value', 'money'], ['total', 'Total income', 'money'], ['gifts', 'Gifts', 'int']],
                'rows' => $rows, 'summary' => ['Total income' => money(array_sum(array_column($rows, 'total'))), 'Project budgets' => money($proj['b']), 'Project spend' => money($proj['s'])]];
    }
    return null;
}

function report_cell(array $col, array $row, bool $plain = false): string
{
    $v = $row[$col[0]] ?? null;
    if ($v === null || $v === '') {
        return '—';
    }
    return match ($col[2]) {
        'money' => number_format((float) $v, 2),
        'int' => number_format((int) $v),
        'dec' => number_format((float) $v, 1),
        'date' => fmt_date((string) $v),
        'label' => label((string) $v),
        default => (string) $v,
    };
}
