<?php
/**
 * Generates database/seed.sql (demonstration data). Deterministic (fixed random seed).
 * Usage:  php tools/generate_seed.php
 * Not needed at runtime - the generated seed.sql / humanitarian360.sql files are shipped.
 */
declare(strict_types=1);
mt_srand(360);
date_default_timezone_set('Asia/Colombo');

const TODAY = '2026-12-09';
function ago(int $days): string { return date('Y-m-d', strtotime(TODAY . " -{$days} days")); }
function pick(array $a) { return $a[mt_rand(0, count($a) - 1)]; }
function esc($v): string
{
    if ($v === null) return 'NULL';
    if (is_int($v) || is_float($v)) return (string) $v;
    return "'" . str_replace(["\\", "'", "\0", "\n", "\r"], ["\\\\", "\\'", "\\0", "\\n", "\\r"], (string) $v) . "'";
}
$sql = [];
function ins(string $table, array $cols, array $rows): void
{
    global $sql;
    if (!$rows) return;
    foreach (array_chunk($rows, 100) as $chunk) {
        $vals = array_map(fn($r) => '(' . implode(',', array_map('esc', $r)) . ')', $chunk);
        $sql[] = "INSERT INTO `$table` (`" . implode('`,`', $cols) . "`) VALUES\n" . implode(",\n", $vals) . ';';
    }
}

/* ----------------------------------------------------------------- settings */
ins('settings', ['skey', 'svalue'], [
    ['org_name', 'Hope Horizon Foundation'], ['org_tagline', 'Dignity, relief and recovery for every community'],
    ['org_email', 'info@hopehorizon.example'], ['org_phone', '+94 11 234 5678'],
    ['org_address', '45 Galle Road, Colombo 03, Sri Lanka'], ['org_registration', 'NGO/REG/2014/0457'], ['org_logo', ''],
    ['currency_symbol', 'Rs.'], ['currency_code', 'LKR'], ['allow_registration', '1'], ['low_stock_alerts', '1'],
    ['mail_enabled', '0'], ['mail_from', 'no-reply@hopehorizon.example'], ['smtp_host', 'smtp.example.com'], ['smtp_port', '587'],
    ['smtp_secure', 'tls'], ['smtp_user', ''], ['smtp_pass', ''],
]);

/* -------------------------------------------------------------- permissions */
$modules = ['beneficiaries', 'projects', 'events', 'emergencies', 'campaigns', 'donations', 'donors', 'volunteers', 'inventory', 'reports', 'users', 'settings', 'audit'];
$perm = [];
$full = [1, 1, 1, 1];
foreach ($modules as $m) {
    $perm[] = ['admin', $m, 1, 1, 1, 1];
    $managerFull = !in_array($m, ['users', 'settings', 'audit', 'reports'], true);
    $perm[] = ['manager', $m, in_array($m, ['users', 'settings', 'audit'], true) ? 0 : 1, $managerFull ? 1 : 0, $managerFull ? 1 : 0, $managerFull ? 1 : 0];
    $staffEdit = in_array($m, ['beneficiaries', 'projects', 'events', 'emergencies', 'campaigns', 'donations', 'donors', 'volunteers', 'inventory'], true);
    $perm[] = ['staff', $m, $staffEdit || $m === 'reports' ? 1 : 0, $staffEdit ? 1 : 0, $staffEdit ? 1 : 0, 0];
    $perm[] = ['volunteer', $m, in_array($m, ['projects', 'events', 'emergencies', 'campaigns', 'volunteers'], true) ? 1 : 0, 0, 0, 0];
    $perm[] = ['donor', $m, in_array($m, ['projects', 'events', 'campaigns', 'donations', 'donors'], true) ? 1 : 0, 0, 0, 0];
}
ins('role_permissions', ['role', 'module', 'can_view', 'can_create', 'can_edit', 'can_delete'], $perm);

/* ------------------------------------------------------------------ regions */
$regionNames = [['Colombo', 'Western'], ['Gampaha', 'Western'], ['Kalutara', 'Western'], ['Kandy', 'Central'], ['Nuwara Eliya', 'Central'], ['Galle', 'Southern'],
    ['Matara', 'Southern'], ['Jaffna', 'Northern'], ['Batticaloa', 'Eastern'], ['Trincomalee', 'Eastern'], ['Ratnapura', 'Sabaragamuwa'], ['Kegalle', 'Sabaragamuwa'],
    ['Badulla', 'Uva'], ['Anuradhapura', 'North Central']];
ins('regions', ['name', 'province'], $regionNames);
$R = count($regionNames);

/* -------------------------------------------------------------------- users */
$users = [
    ['Amara Perera', 'admin@h360.org', 'Admin@123', 'admin', '0771000001', 'active'],
    ['Nimal Fernando', 'manager@h360.org', 'Manager@123', 'manager', '0771000002', 'active'],
    ['Dilani Silva', 'staff@h360.org', 'Staff@123', 'staff', '0771000003', 'active'],
    ['Kasun Jayawardena', 'staff2@h360.org', 'Staff@123', 'staff', '0771000004', 'active'],
    ['Ishara Wickramasinghe', 'volunteer@h360.org', 'Volunteer@123', 'volunteer', '0771000005', 'active'],
    ['Rohan de Mel', 'donor@h360.org', 'Donor@123', 'donor', '0771000006', 'active'],
    ['Shanika Rajapaksa', 'manager2@h360.org', 'Manager@123', 'manager', '0771000007', 'active'],
    ['Tharindu Gunasekara', 'pending@h360.org', 'Pending@123', 'volunteer', '0771000008', 'pending'],
];
$rows = [];
foreach ($users as $i => $u) {
    $rows[] = [$u[0], $u[1], password_hash($u[2], PASSWORD_DEFAULT), $u[3], $u[4], $u[5], $u[5] === 'active' ? ago(mt_rand(0, 3)) . ' ' . sprintf('%02d:%02d:00', mt_rand(8, 17), mt_rand(0, 59)) : null, ago(400 - $i * 10) . ' 09:00:00'];
}
ins('users', ['name', 'email', 'password_hash', 'role', 'phone', 'status', 'last_login_at', 'created_at'], $rows);

/* ---------------------------------------------------------- name generators */
$maleF = ['Kasun', 'Nuwan', 'Saman', 'Chamara', 'Lakmal', 'Ruwan', 'Pradeep', 'Tharaka', 'Sanjeewa', 'Mahesh', 'Anura', 'Prasad', 'Dinesh', 'Janaka', 'Suresh', 'Kumar', 'Ramesh', 'Vijay', 'Arun', 'Mohamed', 'Faisal', 'Imran', 'Rizwan', 'Sunil', 'Bandula', 'Gamini'];
$femF = ['Nadeeka', 'Sandya', 'Chathuri', 'Malsha', 'Sewwandi', 'Kumari', 'Priyanka', 'Anusha', 'Menaka', 'Lakshmi', 'Kavitha', 'Thilini', 'Fathima', 'Nusrath', 'Ayesha', 'Sithara', 'Shanthi', 'Rukmani', 'Vindya', 'Sumudu', 'Hasini', 'Dhanushi'];
$lastN = ['Perera', 'Fernando', 'Silva', 'Jayawardena', 'Wickramasinghe', 'Bandara', 'Gunasekara', 'Rajapaksa', 'Dissanayake', 'Senanayake', 'Kumar', 'Selvarajah', 'Sivakumar', 'Rahman', 'Hameed', 'Nazeer', 'Weerasinghe', 'Herath', 'Amarasinghe', 'Ratnayake', 'Gamage', 'Pathirana', 'Karunaratne', 'Abeysekara', 'Thevarajah', 'Mohamed'];
$streets = ['Temple Road', 'Station Road', 'Lake Drive', 'Main Street', 'School Lane', 'Hill Street', 'Church Road', 'Mill Road', 'Canal Road', 'Market Road'];
function phone(): string { return '07' . pick([0, 1, 2, 5, 6, 7, 8]) . str_pad((string) mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT); }
function person(array $maleF, array $femF, array $lastN, ?string $gender = null): array
{
    $g = $gender ?? (mt_rand(0, 1) ? 'male' : 'female');
    return [pick($g === 'male' ? $maleF : $femF) . ' ' . pick($lastN), $g];
}

/* --------------------------------------------------------------- households */
$housing = ['owned', 'rented', 'temporary_shelter', 'damaged', 'homeless'];
$hh = [];
$H = 60;
for ($i = 1; $i <= $H; $i++) {
    [$name] = person($maleF, $femF, $lastN);
    $region = mt_rand(1, $R);
    $hh[$i] = ['region' => $region, 'head' => $name, 'size' => mt_rand(2, 7)];
    $hrows[] = ['HH-' . str_pad((string) $i, 5, '0', STR_PAD_LEFT), $name, 'No. ' . mt_rand(1, 220) . ', ' . pick($streets) . ', ' . $regionNames[$region - 1][0], $region, $hh[$i]['size'], mt_rand(0, 8) * 5000 + mt_rand(0, 4) * 1000, pick($housing), mt_rand(0, 3) ? null : 'Family affected by recent displacement.'];
}
ins('households', ['code', 'head_name', 'address', 'region_id', 'members_count', 'monthly_income', 'housing_type', 'notes'], $hrows);

/* ------------------------------------------------------------ beneficiaries */
$vuln = ['none', 'none', 'none', 'elderly', 'disabled', 'child_headed', 'widow', 'displaced', 'displaced', 'chronic_illness', 'other'];
$occ = ['Farmer', 'Daily wage labourer', 'Fisherman', 'Tailor', 'Street vendor', 'Student', 'Homemaker', 'Tea estate worker', 'Driver', 'Unemployed', 'Carpenter', 'Mason'];
$N = 180;
$brows = [];
$benRegion = [];
for ($i = 1; $i <= $N; $i++) {
    $hid = $i <= $H ? $i : mt_rand(1, $H);
    $isHead = $i <= $H;
    if ($isHead) {
        [$nm, $g] = [$hh[$hid]['head'], null];
        $g = in_array(explode(' ', $nm)[0], $femF, true) ? 'female' : 'male';
    } else {
        [$nm, $g] = person($maleF, $femF, $lastN);
        $nm = explode(' ', $nm)[0] . ' ' . explode(' ', $hh[$hid]['head'])[1];
    }
    $age = $isHead ? mt_rand(28, 72) : mt_rand(1, 70);
    $dob = date('Y-m-d', strtotime(TODAY . " -{$age} years -" . mt_rand(0, 360) . ' days'));
    $region = $hh[$hid]['region'];
    $benRegion[$i] = $region;
    $brows[] = ['BEN-' . str_pad((string) $i, 5, '0', STR_PAD_LEFT), $hid, $isHead ? 'Head' : pick(['Spouse', 'Son', 'Daughter', 'Mother', 'Father', 'Sibling', 'Grandchild']),
        $nm, $g, $dob, $age >= 18 ? (string) (mt_rand(1950, 2005)) . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT) : null,
        $age >= 16 ? phone() : null, $age >= 18 && mt_rand(0, 2) ? strtolower(str_replace(' ', '.', $nm)) . $i . '@example.com' : null,
        'No. ' . mt_rand(1, 220) . ', ' . pick($streets) . ', ' . $regionNames[$region - 1][0], $region,
        $age < 18 ? 'single' : pick(['single', 'married', 'married', 'married', 'widowed', 'divorced']), $age < 16 ? null : pick($occ),
        $age >= 65 ? 'elderly' : pick($vuln), pick(['active', 'active', 'active', 'active', 'inactive', 'graduated']), mt_rand(1, 4) <= 2 ? 3 : 4, ago(mt_rand(5, 380)) . ' 10:00:00'];
}
ins('beneficiaries', ['code', 'household_id', 'relation_to_head', 'full_name', 'gender', 'date_of_birth', 'national_id', 'phone', 'email', 'address', 'region_id', 'marital_status', 'occupation', 'vulnerability', 'status', 'registered_by', 'created_at'], $brows);

$arows = [];
for ($i = 1; $i <= 140; $i++) {
    $score = mt_rand(20, 95);
    $arows[] = [$i, mt_rand(0, 1) ? 3 : 4, ago(mt_rand(10, 360)), $score, $score >= 55 ? 'eligible' : ($score >= 35 ? 'pending' : 'ineligible'),
        pick(['Food and water', 'Shelter repair', 'Medical care', 'School fees and supplies', 'Livelihood restart', 'Sanitation facilities', 'Cash support']), mt_rand(0, 2) ? 'Home visit completed. Household interviewed.' : null];
}
ins('assessments', ['beneficiary_id', 'assessed_by', 'assessed_on', 'score', 'eligibility', 'needs', 'notes'], $arows);

/* ----------------------------------------------------------------- projects */
$projects = [
    ['Clean Water for Rural Villages', 11, 4800000, 62, 'active', 330, 120, 1, 'Install protected wells and gravity-fed water schemes in remote villages.', "Provide safe drinking water to 6,000 people\nTrain 12 village water committees"],
    ['School Supplies & Scholarships', 4, 2600000, 48, 'active', 290, 60, 7, 'Scholarships and learning materials for children from low-income families.', "Support 900 students\nReduce dropout rate by 20%"],
    ['Mobile Health Clinics', 9, 3900000, 71, 'active', 350, 30, 2, 'Monthly mobile clinics with a doctor, nurse and basic medicines.', "Reach 18 remote communities\nScreen 4,000 patients"],
    ['Flood Recovery Housing', 2, 7200000, 35, 'active', 200, 150, 2, 'Rebuild flood-damaged homes with safer, raised foundations.', "Rebuild 60 homes\nTrain local masons"],
    ["Women's Livelihood Support", 8, 1800000, 55, 'active', 260, 90, 7, 'Start-up grants and training for women-led micro-businesses.', "Train 250 women\nIssue 120 start-up grants"],
    ['Child Nutrition Programme', 5, 2200000, 80, 'active', 400, -20, 2, 'Supplementary feeding and growth monitoring for children under five.', "Reduce acute malnutrition by 30%\nParent nutrition workshops"],
    ['Community Disaster Preparedness', 6, 1500000, 5, 'planning', 20, -300, 7, 'Early warning systems and drills in coastal and low-lying communities.', "Form 20 response committees\nRun 40 community drills"],
    ['Solar Lighting for Schools', 14, 1200000, 100, 'completed', 420, 40, 2, 'Solar lighting and charging stations for rural schools.', "Light up 25 schools"],
    ['Emergency Food Bank', 1, 3100000, 90, 'active', 380, -40, 7, 'Rotating food bank supplying dry rations during shocks.', "Maintain 3-month buffer stock\nServe 5,000 families"],
    ['Sanitation & Hygiene Training', 13, 900000, 25, 'on_hold', 150, 120, 2, 'Hygiene promotion and latrine construction.', "Build 150 latrines\nHygiene training for 40 schools"],
    ['Elderly Care Outreach', 7, 1400000, 0, 'planning', 10, -250, 7, 'Home-visit and day-care support for isolated older people.', "Support 300 elders"],
    ['Landslide Resettlement Support', 12, 5400000, 42, 'active', 120, 200, 2, 'Safe relocation and livelihood support for landslide-affected families.', "Resettle 80 families\nRestore livelihoods"],
];
$prow = [];
foreach ($projects as $i => $p) {
    $start = ago($p[5]);
    $end = $p[6] >= 0 ? ago(-$p[6]) : ago(-$p[6] * -1);
    $end = date('Y-m-d', strtotime($start . ' +' . max(180, abs($p[5]) + abs($p[6])) . ' days'));
    $spent = (int) round($p[2] * $p[3] / 100 * mt_rand(85, 105) / 100);
    $prow[] = ['PRJ-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT), $p[0], $p[8], $p[9], $p[1], $p[2], $spent, $start, $end, $p[4], $p[3], $p[7], 2, ago($p[5] + 5) . ' 09:00:00'];
}
ins('projects', ['code', 'name', 'description', 'objectives', 'region_id', 'budget', 'spent', 'start_date', 'end_date', 'status', 'progress', 'manager_id', 'created_by', 'created_at'], $prow);

$urows = [];
foreach ($projects as $i => $p) {
    if ($p[3] === 0) continue;
    $steps = $p[3] >= 100 ? [20, 45, 75, 100] : array_values(array_filter([(int) ($p[3] * .35), (int) ($p[3] * .7), $p[3]], fn($x) => $x > 0));
    foreach ($steps as $k => $pg) {
        $urows[] = [$i + 1, $pg, pick(['Site assessment and community consultations completed.', 'Procurement completed and materials delivered.', 'Field implementation under way; local committees engaged.', 'Monitoring visit held; targets on track.', 'Phase milestone reached and verified by the project manager.']), $p[7], ago(max(1, $p[5] - 30 - $k * 60)) . ' 14:00:00'];
    }
}
ins('project_updates', ['project_id', 'progress', 'note', 'created_by', 'created_at'], $urows);

/* ---------------------------------------------------------------- emergencies */
$emerg = [
    ['Ratnapura River Flooding', 'flood', 11, 'Kalu Ganga basin: Ratnapura town, Kuruwita, Eheliyagoda', 8400, 'critical', 'responding', 62, 24, 3, 'Heavy monsoon rains caused the Kalu Ganga to overflow, displacing thousands of families.'],
    ['Badulla Landslide', 'landslide', 13, 'Haldummulla and Passara divisions', 1250, 'high', 'responding', 48, 30, 4, 'Multiple landslides cut road access and buried homes in two divisions.'],
    ['Jaffna Peninsula Drought', 'drought', 8, 'Valikamam and Thenmaradchi', 5200, 'medium', 'stabilized', 80, 90, 3, 'Prolonged dry spell has depleted wells; water bowser support under way.'],
    ['Cyclone Warning – Trincomalee Coast', 'cyclone', 10, 'Coastal villages from Kuchchaveli to Nilaveli', 3100, 'high', 'reported', 10, 4, 7, 'Early warning issued; pre-positioning supplies and mobilising volunteers.'],
    ['Colombo Settlement Fire', 'fire', 1, 'Maradana low-income settlement', 420, 'medium', 'resolved', 100, 60, 3, 'Fire destroyed 70 temporary dwellings; emergency shelter and kits distributed.'],
    ['Gampaha Dengue Outbreak', 'epidemic', 2, 'Wattala, Ja-Ela and Negombo areas', 2300, 'high', 'responding', 35, 18, 4, 'Sharp increase in dengue cases; fogging, clean-up drives and awareness campaigns.'],
    ['Kalutara Flash Floods', 'flood', 3, 'Horana and Bulathsinhala', 900, 'medium', 'closed', 100, 150, 3, 'Flash floods damaged homes; response completed and recovery handed over.'],
    ['Nuwara Eliya Landslide Risk', 'landslide', 5, 'Ambagamuwa estates', 600, 'low', 'reported', 0, 2, 7, 'Slopes flagged by NBRO as high risk; community evacuation planning under way.'],
];
$erows = [];
foreach ($emerg as $i => $e) {
    $erows[] = ['EMG-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT), $e[0], $e[1], $e[10], $e[2], $e[3], $e[4], $e[5], $e[6], $e[7], ago($e[8]), $e[9], 2, ago($e[8]) . ' 08:00:00'];
}
ins('emergencies', ['code', 'title', 'emergency_type', 'description', 'region_id', 'affected_area', 'affected_people', 'priority', 'status', 'progress', 'reported_on', 'lead_id', 'created_by', 'created_at'], $erows);

$rrows = [];
$reqTypes = ['food', 'shelter', 'medical', 'water', 'rescue', 'other'];
for ($i = 1; $i <= 36; $i++) {
    $eid = pick([1, 1, 1, 2, 2, 3, 4, 5, 6, 6, 7]);
    [$nm] = person($maleF, $femF, $lastN);
    $rrows[] = [$eid, mt_rand(0, 2) ? null : mt_rand(1, $N), $nm, pick($reqTypes), pick(['Family of five needs dry rations', 'Requires temporary shelter materials', 'Elderly member needs urgent medical attention', 'No access to safe drinking water', 'Stranded household requires evacuation', 'Needs blankets and hygiene kits']),
        pick(['low', 'medium', 'medium', 'high', 'critical']), pick(['open', 'open', 'in_progress', 'in_progress', 'fulfilled', 'rejected']), mt_rand(3, 4), ago(mt_rand(1, 40)) . ' 11:00:00'];
}
ins('emergency_requests', ['emergency_id', 'beneficiary_id', 'requester_name', 'request_type', 'description', 'priority', 'status', 'created_by', 'created_at'], $rrows);

$teamRows = [];
$seen = [];
foreach ([[1, 3, 'Field coordinator'], [1, 4, 'Logistics officer'], [1, 5, 'Volunteer – first aid'], [1, 2, 'Operations manager'], [2, 4, 'Field coordinator'], [2, 5, 'Volunteer – distribution'], [2, 3, 'Assessment lead'], [3, 3, 'Water supply coordinator'],
    [4, 7, 'Preparedness lead'], [4, 4, 'Logistics officer'], [6, 3, 'Community health liaison'], [6, 5, 'Volunteer – awareness'], [5, 4, 'Shelter coordinator']] as $t) {
    $teamRows[] = [$t[0], $t[1], $t[2], ago(mt_rand(1, 40))];
}
ins('emergency_team', ['emergency_id', 'user_id', 'team_role', 'assigned_on'], $teamRows);

$eu = [];
foreach ($emerg as $i => $e) {
    if ($e[7] === 0) continue;
    foreach (array_values(array_filter([(int) ($e[7] * .3), (int) ($e[7] * .65), $e[7]])) as $k => $pg) {
        $eu[] = [$i + 1, $pg, pick(['Rapid assessment completed; priority areas identified.', 'Relief items dispatched from the nearest hub.', 'Temporary shelters set up; medical team deployed.', 'Access restored to affected villages; distributions continuing.', 'Situation stabilising; transitioning to recovery planning.']), 3, ago(max(0, $e[8] - 3 - $k * 7)) . ' 16:00:00'];
    }
}
ins('emergency_updates', ['emergency_id', 'progress', 'note', 'created_by', 'created_at'], $eu);

/* ---------------------------------------------------------- assistance rows */
$asRows = [];
for ($i = 0; $i < 260; $i++) {
    $b = mt_rand(1, $N);
    $type = pick(['food', 'food', 'cash', 'shelter', 'medical', 'education', 'water', 'livelihood']);
    $val = ['food' => mt_rand(2, 8) * 1500, 'cash' => mt_rand(2, 10) * 5000, 'shelter' => mt_rand(4, 20) * 5000, 'medical' => mt_rand(1, 6) * 4000, 'education' => mt_rand(2, 8) * 3000, 'water' => mt_rand(1, 4) * 2500, 'livelihood' => mt_rand(5, 20) * 5000][$type];
    $useEmerg = mt_rand(0, 2) === 0;
    $asRows[] = [$b, $useEmerg ? null : mt_rand(1, 12), $useEmerg ? pick([1, 2, 3, 5, 6, 7]) : null, $type,
        ['food' => 'Dry ration pack (rice, dhal, oil, sugar)', 'cash' => 'Cash transfer', 'shelter' => 'Roofing sheets and repair kit', 'medical' => 'Medical consultation and medicines', 'education' => 'School supplies and fees', 'water' => 'Water filter and storage tank', 'livelihood' => 'Livelihood start-up grant'][$type],
        $val, ago(mt_rand(1, 340)), mt_rand(3, 4)];
}
ins('assistance', ['beneficiary_id', 'project_id', 'emergency_id', 'assistance_type', 'description', 'value', 'given_on', 'given_by'], $asRows);

/* ---------------------------------------------------------------- donors etc */
ins('donation_categories', ['name', 'category_type', 'description'], [
    ['General Fund', 'cash', 'Unrestricted donations used where the need is greatest'], ['Emergency Relief', 'cash', 'Disaster response funding'],
    ['Education Support', 'cash', 'Scholarships and school supplies'], ['Medical Aid', 'cash', 'Health clinics and treatment support'],
    ['Food Supplies', 'in_kind', 'Dry rations and food items'], ['Clothing & Blankets', 'in_kind', 'New or lightly used clothing and bedding'],
    ['Medical Supplies', 'in_kind', 'Medicines and first aid supplies'], ['Shelter Materials', 'in_kind', 'Tarpaulins, roofing sheets and tools'],
]);

$donorRows = [[6, 'Rohan de Mel', 'individual', 'donor@h360.org', '0771000006', 'No. 12, Flower Road, Colombo 07']];
$orgs = ['Lanka Tea Exporters Ltd', 'Serendib Textiles (Pvt) Ltd', 'Ceylon Hardware Co.', 'Island Bank Staff Fund', 'Rotary Club of Colombo North', 'Lions Club of Kandy', 'Green Valley Foundation', 'Blue Lagoon Hotels', 'Sunrise Dairy Products', 'Diaspora Friends of Lanka (UK)', 'Northern Traders Association'];
foreach ($orgs as $o) {
    $donorRows[] = [null, $o, pick(['organization', 'corporate']), strtolower(preg_replace('/[^a-z]/i', '', explode(' ', $o)[0])) . '@example.org', phone(), 'Colombo, Sri Lanka'];
}
for ($i = 0; $i < 18; $i++) {
    [$nm] = person($maleF, $femF, $lastN);
    $donorRows[] = [null, $nm, 'individual', strtolower(str_replace(' ', '.', $nm)) . mt_rand(1, 99) . '@example.com', phone(), mt_rand(1, 200) . ', ' . pick($streets)];
}
ins('donors', ['user_id', 'name', 'donor_type', 'email', 'phone', 'address'], $donorRows);
$D = count($donorRows);

$campaigns = [
    ['Clean Water 2026', 'Bring safe drinking water to 6,000 rural residents', 2500000, 320, 'active', 1],
    ['Back to School', 'Fund scholarships and school kits for 900 children', 1200000, 260, 'completed', 2],
    ['Flood Relief Fund 2026', 'Emergency shelter, food and recovery for flood-affected families', 4000000, 150, 'active', 4],
    ['Mobile Clinics Drive', 'Keep mobile health clinics running for the next 12 months', 1800000, 220, 'active', 3],
    ['Winter Food Bank Appeal', 'Stock the food bank ahead of the festive season', 900000, 25, 'active', 9],
    ['Year-End Giving 2026', 'Unrestricted year-end appeal', 3000000, 40, 'active', null],
    ['Landslide Appeal', 'Support families displaced by the Badulla and Kegalle landslides', 2200000, 45, 'active', 12],
    ["Women Entrepreneurs Fund", 'Start-up grants for women-led businesses', 750000, 400, 'completed', 5],
    ['Elderly Care Launch', 'Seed funding for the elderly outreach programme', 600000, -15, 'draft', 11],
];
$crow = [];
foreach ($campaigns as $c) {
    $s = ago($c[3]);
    $crow[] = [$c[0], $c[1], $c[1] . '. Every contribution is tracked and reported transparently.', $c[2], $s, $c[4] === 'completed' ? ago(max(5, $c[3] - 150)) : date('Y-m-d', strtotime($s . ' +240 days')), $c[4], $c[5], 2, $s . ' 09:00:00'];
}
ins('campaigns', ['name', 'objective', 'description', 'target_amount', 'start_date', 'end_date', 'status', 'project_id', 'created_by', 'created_at'], $crow);

/* ----------------------------------------------------------------- donations */
$don = [];
$seqByYear = [];
for ($i = 0; $i < 240; $i++) {
    $days = (int) round(pow(mt_rand(0, 1000) / 1000, 0.8) * 365); // skew toward recent months
    $date = ago($days);
    $year = substr($date, 0, 4);
    $seqByYear[$year] = ($seqByYear[$year] ?? 0) + 1;
    $kind = mt_rand(1, 10) <= 3 ? 'in_kind' : 'cash';
    $cat = $kind === 'cash' ? pick([1, 1, 2, 2, 3, 4]) : pick([5, 6, 7, 8]);
    $amount = $kind === 'cash' ? pick([2500, 5000, 10000, 15000, 25000, 50000, 75000, 100000, 150000, 250000]) * (mt_rand(1, 3) === 1 ? 1 : 1) : mt_rand(3, 40) * 2500;
    $campaign = mt_rand(0, 3) ? mt_rand(1, 8) : null;
    $item = $kind === 'in_kind' ? pick(['120 kg rice and 40 kg dhal', '200 blankets', '60 tarpaulin sheets', 'Assorted medicines and first-aid kits', '300 school bags with supplies', '80 packs of children\'s clothing']) : null;
    $don[] = [sprintf('RCT-%s-%05d', $year, $seqByYear[$year]), mt_rand(1, $D), $campaign, $cat, $kind, $amount, $item,
        $kind === 'in_kind' ? 'other' : pick(['bank_transfer', 'bank_transfer', 'cash', 'cheque', 'card_offline']), $date, mt_rand(1, 40) === 1 ? 'pending' : (mt_rand(1, 60) === 1 ? 'cancelled' : 'received'), null, mt_rand(3, 4), $date . ' 12:00:00'];
}
usort($don, fn($a, $b) => strcmp($a[0], $b[0]));
ins('donations', ['receipt_no', 'donor_id', 'campaign_id', 'category_id', 'donation_type', 'amount', 'item_description', 'payment_method', 'donated_on', 'status', 'notes', 'recorded_by', 'created_at'], $don);
// A few larger gifts from the demo donor so the donor dashboard has substance.
$sql[] = "INSERT INTO `donations` (`receipt_no`,`donor_id`,`campaign_id`,`category_id`,`donation_type`,`amount`,`item_description`,`payment_method`,`donated_on`,`status`,`recorded_by`) VALUES\n"
    . "('RCT-2026-90001',1,1,1,'cash',75000,NULL,'bank_transfer','" . ago(130) . "','received',3),\n"
    . "('RCT-2026-90002',1,3,2,'cash',50000,NULL,'bank_transfer','" . ago(60) . "','received',3),\n"
    . "('RCT-2026-90003',1,6,1,'cash',100000,NULL,'bank_transfer','" . ago(12) . "','received',4);";

/* ---------------------------------------------------------------- volunteers */
$skills = ['First aid, Logistics', 'Teaching, Child care', 'Translation (Sinhala/Tamil/English)', 'Driving, Logistics', 'Medical (nursing)', 'Social media, Photography', 'Construction, Carpentry', 'Counselling', 'Data entry, Accounting', 'Cooking, Food distribution'];
$vrows = [[5, 'VOL-0001', 'Ishara Wickramasinghe', 'volunteer@h360.org', '0771000005', 1, 'First aid, Logistics, Translation (Sinhala/English)', 'Three years volunteering with flood relief teams.', 'weekends', 'active', ago(300)]];
for ($i = 2; $i <= 30; $i++) {
    [$nm] = person($maleF, $femF, $lastN);
    $vrows[] = [null, sprintf('VOL-%04d', $i), $nm, strtolower(str_replace(' ', '.', $nm)) . $i . '@example.com', phone(), mt_rand(1, $R), pick($skills), pick(['New volunteer.', 'Two years in community development.', 'Former teacher with field experience.', 'Student volunteer, active during holidays.', 'Retired nurse, fully trained in first aid.']), pick(['weekdays', 'weekends', 'evenings', 'full_time', 'flexible']), pick(['active', 'active', 'active', 'on_leave', 'inactive']), ago(mt_rand(20, 480))];
}
ins('volunteers', ['user_id', 'code', 'full_name', 'email', 'phone', 'region_id', 'skills', 'experience', 'availability', 'status', 'joined_on'], $vrows);

$va = [[1, 1, null, 'Water committee trainer', ago(120), null, 'active', 3], [1, null, 1, 'First aid volunteer', ago(20), null, 'active', 3], [1, 3, null, 'Clinic registration assistant', ago(200), ago(90), 'completed', 3]];
$roles = ['Distribution assistant', 'Field enumerator', 'Logistics helper', 'Community mobiliser', 'Teaching assistant', 'Clinic assistant', 'Data collector', 'Driver'];
for ($i = 0; $i < 40; $i++) {
    $useE = mt_rand(0, 3) === 0;
    $st = pick(['assigned', 'active', 'active', 'completed', 'withdrawn']);
    $start = ago(mt_rand(10, 260));
    $va[] = [mt_rand(2, 30), $useE ? null : mt_rand(1, 12), $useE ? mt_rand(1, 6) : null, pick($roles), $start, $st === 'completed' ? date('Y-m-d', strtotime($start . ' +45 days')) : null, $st, mt_rand(3, 4)];
}
ins('volunteer_assignments', ['volunteer_id', 'project_id', 'emergency_id', 'role_title', 'start_date', 'end_date', 'status', 'assigned_by'], $va);

$att = [];
for ($i = 0; $i < 360; $i++) {
    $v = $i < 40 ? 1 : mt_rand(1, 30);
    $st = pick(['present', 'present', 'present', 'present', 'late', 'absent']);
    $att[] = [$v, mt_rand(0, 4) ? mt_rand(1, 12) : null, ago(mt_rand(0, 330)), $st === 'absent' ? 0 : pick([2, 3, 4, 4.5, 5, 6, 8]), $st, null, mt_rand(3, 4)];
}
ins('attendance', ['volunteer_id', 'project_id', 'work_date', 'hours', 'status', 'notes', 'recorded_by'], $att);

/* ---------------------------------------------------------------- inventory */
$wh = [['Colombo Central Warehouse', '120 Baseline Road, Colombo 09', 1, 'Mahinda Silva', 20000], ['Kandy Regional Depot', '8 Peradeniya Road, Kandy', 4, 'Sudarshani Bandara', 9000], ['Ratnapura Relief Hub', '22 Colombo Road, Ratnapura', 11, 'Chaminda Gamage', 7000], ['Jaffna Northern Depot', '15 KKS Road, Jaffna', 8, 'Selvam Thevarajah', 6000]];
ins('warehouses', ['name', 'location', 'region_id', 'manager_name', 'capacity_units', 'status'], array_map(fn($w) => [$w[0], $w[1], $w[2], $w[3], $w[4], 'active'], $wh));
// name, category, unit, reorder, cost, targetFinalStock(null = random)
$items = [
    ['Rice (white, 25kg sack)', 'food', 'sack', 80, 7200], ['Dhal (5kg bag)', 'food', 'bag', 120, 1900], ['Cooking oil (1L)', 'food', 'bottle', 200, 780], ['Milk powder (400g)', 'food', 'pack', 150, 980],
    ['Bottled drinking water (1.5L)', 'water_sanitation', 'bottle', 600, 110], ['Water purification tablets', 'water_sanitation', 'strip', 300, 85], ['Household water filter', 'water_sanitation', 'pcs', 40, 6500],
    ['Family tent (6-person)', 'shelter', 'pcs', 30, 24000], ['Tarpaulin sheet (4x5m)', 'shelter', 'pcs', 150, 3800], ['Sleeping mat', 'shelter', 'pcs', 100, 750], ['Blanket', 'clothing', 'pcs', 150, 1450],
    ['Mosquito net', 'medical', 'pcs', 120, 900], ['First aid kit', 'medical', 'kit', 60, 4200], ['ORS sachets', 'medical', 'box', 100, 650], ['Paracetamol 500mg', 'medical', 'strip', 400, 45],
    ['Hygiene kit (family)', 'water_sanitation', 'kit', 120, 2600], ['Hand sanitizer (500ml)', 'water_sanitation', 'bottle', 100, 520], ['School bag with supplies', 'education', 'set', 150, 2800], ['Exercise books (pack of 10)', 'education', 'pack', 200, 650],
    ['Solar lantern', 'equipment', 'pcs', 60, 3500], ['Torch light', 'equipment', 'pcs', 80, 850], ['Gumboots (adult)', 'clothing', 'pair', 60, 2400],
];
$irows = [];
foreach ($items as $i => $it) {
    $irows[] = [sprintf('SKU-%04d', $i + 1), $it[0], $it[1], $it[2], $it[3], $it[4], null, 'active'];
}
ins('inventory_items', ['sku', 'name', 'category', 'unit', 'reorder_level', 'unit_cost', 'description', 'status'], $irows);

$lowItems = [9, 13, 14, 12, 21]; // 1-based indexes forced below reorder level
$stock = [];
$mv = [];
foreach ($items as $i => $it) {
    $iid = $i + 1;
    $whs = array_slice([1, 2, 3, 4], 0, mt_rand(1, 3));
    shuffle($whs);
    foreach (array_slice($whs, 0, mt_rand(1, 3)) as $w) {
        $qty = (int) round($it[3] * mt_rand(12, 40) / 10);
        $stock[$iid][$w] = 0;
        $date = ago(mt_rand(200, 340));
        $mv[] = [$date, $iid, $w, 'in', $qty, null, null, null, 'GRN-' . mt_rand(1000, 9999), 'Opening stock / purchase receipt'];
        $stock[$iid][$w] += $qty;
        for ($k = 0; $k < mt_rand(1, 3); $k++) {
            $date = ago(mt_rand(30, 190));
            $in = mt_rand(1, 3) === 1 ? (int) round($it[3] * mt_rand(5, 15) / 10) : 0;
            if ($in) {
                $mv[] = [$date, $iid, $w, 'in', $in, null, null, null, 'GRN-' . mt_rand(1000, 9999), 'Donation received'];
                $stock[$iid][$w] += $in;
            }
        }
    }
    foreach ($stock[$iid] as $w => $have) {
        $outs = mt_rand(2, 5);
        for ($k = 0; $k < $outs; $k++) {
            $type = pick(['distribution', 'distribution', 'out', 'allocation']);
            $maxOut = (int) floor($stock[$iid][$w] * 0.28);
            if ($maxOut < 1) continue;
            $q = mt_rand(1, $maxOut);
            $stock[$iid][$w] -= $q;
            $mv[] = [ago(mt_rand(1, 180)), $iid, $w, $type, $q, $type === 'allocation' || $type === 'distribution' ? ($k % 2 ? mt_rand(1, 12) : null) : null, $type !== 'out' && $k % 2 === 0 ? pick([1, 2, 5, 6]) : null, null, 'ISS-' . mt_rand(1000, 9999), $type === 'distribution' ? 'Distributed to affected households' : null];
        }
    }
    if (in_array($iid, $lowItems, true)) {
        // force a deliberately low final stock (a final issue that leaves < reorder level)
        $w = array_key_first($stock[$iid]);
        $target = max(1, (int) floor($it[3] * mt_rand(20, 70) / 100));
        $total = array_sum($stock[$iid]);
        $drain = $total - $target;
        foreach ($stock[$iid] as $ww => $have) {
            if ($drain <= 0) break;
            $take = min($have, $drain);
            if ($take > 0) {
                $stock[$iid][$ww] -= $take;
                $drain -= $take;
                $mv[] = [ago(mt_rand(1, 6)), $iid, $ww, 'distribution', $take, null, pick([1, 2]), null, 'ISS-' . mt_rand(1000, 9999), 'Emergency distribution'];
            }
        }
    }
}
usort($mv, fn($a, $b) => strcmp($a[0], $b[0]));
$mrows = array_map(fn($m) => [$m[1], $m[2], $m[3], $m[4], $m[5], $m[6], $m[7], $m[8], $m[9], $m[0], mt_rand(3, 4)], $mv);
// stock_levels must exist before movements reference them logically; insert both (no FK between them)
$slrows = [];
foreach ($stock as $iid => $byWh) {
    foreach ($byWh as $w => $q) {
        $slrows[] = [$iid, $w, max(0, $q)];
    }
}
ins('stock_levels', ['item_id', 'warehouse_id', 'quantity'], $slrows);
ins('stock_movements', ['item_id', 'warehouse_id', 'movement_type', 'quantity', 'project_id', 'emergency_id', 'beneficiary_id', 'reference', 'notes', 'moved_on', 'created_by'], $mrows);

/* ------------------------------------------------------------------- events */
$events = [
    ['Volunteer orientation session', 'training', 3, 'Colombo head office', 'Orientation for new volunteers: safeguarding, first aid and field safety.', null],
    ['Food distribution - Maradana', 'distribution', 6, 'Maradana Community Hall', 'Dry ration distribution for 300 registered families.', 9],
    ['Donor appreciation evening', 'fundraiser', 9, 'Colombo head office', 'Annual evening to thank donors and share impact stories.', null],
    ['Mobile clinic - Batticaloa', 'field_visit', 11, 'Kattankudy Primary School', 'Monthly mobile clinic day.', 3],
    ['Quarterly project review', 'meeting', 19, 'Colombo head office', 'Programme managers review progress, risks and budgets.', null],
    ['New Year fundraising gala', 'fundraiser', 27, 'Galle Face Hotel Ballroom', 'Charity dinner supporting the Year-End Giving appeal.', null],
    ['Disaster preparedness training - Galle', 'training', 34, 'Galle Divisional Secretariat', 'Community response committee training.', 7],
    ['Partner coordination meeting', 'meeting', 2, 'Online (video call)', 'Coordination with district authorities on cyclone preparedness.', null],
    ['Water scheme handover - Ratnapura', 'field_visit', -20, 'Eheliyagoda Village', 'Handover of completed water scheme to community committee.', 1],
    ['Back-to-school kit distribution', 'distribution', -75, 'Kandy Regional Depot', 'Distribution of school kits to scholarship students.', 2],
    ['Staff safeguarding workshop', 'training', -40, 'Colombo head office', 'Annual safeguarding and code-of-conduct refresher.', null],
    ['Flood response debrief', 'meeting', -12, 'Colombo head office', 'Lessons learned from the Kalutara flash floods response.', null],
];
$evrows = [];
foreach ($events as $e) {
    $evrows[] = [$e[0], $e[1], date('Y-m-d', strtotime(TODAY . " +{$e[2]} days")) . ' ' . pick(['09:00:00', '10:30:00', '14:00:00', '18:30:00']), $e[3], $e[4], $e[5], 2];
}
ins('events', ['title', 'event_type', 'event_date', 'location', 'description', 'project_id', 'created_by'], $evrows);

/* ------------------------------------------------------------ notifications */
$notif = [];
$templates = [
    ['emergency', 'HIGH EMERGENCY: Badulla Landslide', 'Priority High · 1,250 people affected.', 'modules/emergencies/view.php?id=2'],
    ['low_stock', 'Low stock: First aid kit', 'Only 18 kit left (reorder level 60).', 'modules/inventory/stock.php?id=13'],
    ['donation', 'New donation received', 'Rohan de Mel donated Rs. 100,000.00 (RCT-2026-90003).', 'modules/donations/index.php'],
    ['project', 'New project created', 'Landslide Resettlement Support has been created.', 'modules/projects/view.php?id=12'],
    ['assignment', 'Volunteer assigned', 'Ishara Wickramasinghe was assigned to Ratnapura River Flooding.', 'modules/volunteers/view.php?id=1'],
    ['campaign', 'New campaign created', 'Landslide Appeal was created.', 'modules/campaigns/index.php'],
];
foreach ([1, 2, 3, 4, 7] as $uid) {
    foreach ($templates as $k => $t) {
        if ($uid > 2 && in_array($t[0], ['campaign', 'project'], true)) continue;
        $notif[] = [$uid, $t[0], $t[1], $t[2], $t[3], $k < 3 ? 0 : 1, ago($k * 2 + mt_rand(0, 1)) . ' ' . sprintf('%02d:%02d:00', mt_rand(8, 18), mt_rand(0, 59))];
    }
}
$notif[] = [5, 'assignment', 'New volunteer assignment', 'You have been assigned to Ratnapura River Flooding as First aid volunteer.', 'modules/volunteers/view.php?id=1', 0, ago(2) . ' 09:30:00'];
$notif[] = [5, 'emergency', 'HIGH EMERGENCY: Badulla Landslide', 'Priority High · 1,250 people affected.', 'modules/emergencies/view.php?id=2', 0, ago(3) . ' 08:10:00'];
$notif[] = [6, 'donation', 'Thank you for your donation', 'Your donation RCT-2026-90003 was recorded.', 'modules/donations/index.php', 0, ago(12) . ' 12:05:00'];
ins('notifications', ['user_id', 'type', 'title', 'message', 'link', 'is_read', 'created_at'], $notif);

/* ------------------------------------------------- audit & login history */
$audit = [];
$acts = [['create', 'beneficiaries', 'Created beneficiary #%d'], ['update', 'projects', 'Updated project #%d'], ['create', 'donations', 'Created donation #%d'], ['update', 'emergencies', 'Updated emergency case #%d'],
    ['create', 'stock_movements', 'Created stock movement #%d'], ['update', 'volunteers', 'Updated volunteer #%d'], ['create', 'volunteer_assignments', 'Created assignment #%d'], ['export', 'donations', 'Exported donations to CSV (120 rows)'], ['settings', 'settings', 'Updated organization profile']];
for ($i = 0; $i < 70; $i++) {
    $a = pick($acts);
    $audit[] = [pick([1, 2, 3, 3, 4, 4, 7]), $a[0], $a[1], mt_rand(1, 60), sprintf($a[2], mt_rand(1, 60)), '127.0.0.1', ago(mt_rand(0, 25)) . ' ' . sprintf('%02d:%02d:%02d', mt_rand(7, 19), mt_rand(0, 59), mt_rand(0, 59))];
}
usort($audit, fn($a, $b) => strcmp($a[6], $b[6]));
ins('audit_logs', ['user_id', 'action', 'entity', 'entity_id', 'summary', 'ip_address', 'created_at'], $audit);

$lh = [];
$emails = [1 => 'admin@h360.org', 2 => 'manager@h360.org', 3 => 'staff@h360.org', 4 => 'staff2@h360.org', 5 => 'volunteer@h360.org', 6 => 'donor@h360.org', 7 => 'manager2@h360.org'];
for ($i = 0; $i < 40; $i++) {
    $uid = mt_rand(1, 7);
    $ok = mt_rand(1, 8) !== 1;
    $lh[] = [$ok ? $uid : (mt_rand(0, 1) ? $uid : null), $ok ? $emails[$uid] : pick([$emails[$uid], 'unknown@example.com']), '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/126.0', $ok ? 1 : 0, $ok ? null : 'bad_credentials', ago(mt_rand(0, 20)) . ' ' . sprintf('%02d:%02d:00', mt_rand(7, 20), mt_rand(0, 59))];
}
usort($lh, fn($a, $b) => strcmp($a[6], $b[6]));
ins('login_history', ['user_id', 'email', 'ip_address', 'user_agent', 'success', 'reason', 'created_at'], $lh);

/* -------------------------------------------------------------- link users */
$sql[] = "UPDATE `projects` p SET p.spent = LEAST(p.spent, p.budget);";

$header = "-- HUMANITARIAN360 demonstration data (generated by tools/generate_seed.php)\nUSE `humanitarian360`;\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
file_put_contents(__DIR__ . '/../database/seed.sql', $header . implode("\n\n", $sql) . "\n\nSET FOREIGN_KEY_CHECKS = 1;\n");
echo "seed.sql written (" . count($sql) . " statements)\n";
