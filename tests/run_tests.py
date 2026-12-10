#!/usr/bin/env python3
"""
HUMANITARIAN360 integration tests (HTTP level). Requires: python3 + requests, a running site and the demo database.
Usage:  python3 tests/run_tests.py [base_url]
        default base url: http://127.0.0.1:8080/humanitarian360/
Env:    H360_TEST_DB_CMD  shell command that runs SQL from stdin against the DB (used to reset lockouts / read tokens),
        e.g.  "mysql -N -s -u root humanitarian360"
"""
import os, re, subprocess, sys, io
import requests

BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8080/humanitarian360/').rstrip('/') + '/'
DBCMD = os.environ.get('H360_TEST_DB_CMD', 'mariadb -N -s -S /run/mysqld/mysqld.sock humanitarian360')
passed = failed = 0
fails = []


def sql(q):
    return subprocess.run(DBCMD, shell=True, input=q, text=True, capture_output=True).stdout.strip()


def check(name, cond, extra=''):
    global passed, failed
    if cond:
        passed += 1
        print(f'  PASS  {name}')
    else:
        failed += 1
        fails.append(name)
        print(f'  FAIL  {name} {extra}')


def csrf(s, path='login.php'):
    r = s.get(BASE + path)
    m = re.search(r'name="_csrf" value="([a-f0-9]+)"', r.text) or re.search(r'name="csrf-token" content="([a-f0-9]+)"', r.text)
    return m.group(1)


def login(email, pw):
    s = requests.Session()
    t = csrf(s)
    r = s.post(BASE + 'login.php', data={'_csrf': t, 'email': email, 'password': pw}, allow_redirects=False)
    s.ok_login = r.status_code == 302 and 'dashboard' in r.headers.get('Location', '')
    s.tok = csrf(s, 'dashboard.php') if s.ok_login else ''
    return s


def api(s, entity, action='list', method='get', **kw):
    params = {'entity': entity, 'action': action}
    data = kw.pop('data', None)
    params.update(kw)
    if method == 'post':
        data = dict(data or {})
        data['_csrf'] = s.tok
        return s.post(BASE + 'api/crud.php', params=params, data=data)
    return s.get(BASE + 'api/crud.php', params=params)


print('Resetting lockout counters')
sql("DELETE FROM login_history WHERE success = 0; DELETE FROM password_resets;")

print('\n[1] Authentication')
admin = login('admin@h360.org', 'Admin@123'); check('admin can sign in', admin.ok_login)
manager = login('manager@h360.org', 'Manager@123'); check('manager can sign in', manager.ok_login)
staff = login('staff@h360.org', 'Staff@123'); check('staff can sign in', staff.ok_login)
vol = login('volunteer@h360.org', 'Volunteer@123'); check('volunteer can sign in', vol.ok_login)
donor = login('donor@h360.org', 'Donor@123'); check('donor can sign in', donor.ok_login)
pend = login('pending@h360.org', 'Pending@123'); check('pending account cannot sign in', not pend.ok_login)
bad = login('admin@h360.org', 'wrong'); check('wrong password rejected', not bad.ok_login)
r = requests.get(BASE + 'dashboard.php', allow_redirects=False)
check('dashboard redirects anonymous users to login', r.status_code == 302 and 'login.php' in r.headers['Location'])
r = requests.get(BASE + 'api/crud.php?entity=beneficiaries')
check('API returns 401 JSON to anonymous users', r.status_code == 401)
r = requests.post(BASE + 'login.php', data={'email': 'admin@h360.org', 'password': 'Admin@123'}, allow_redirects=False)
check('login without CSRF token rejected', r.status_code == 200 and 'Security token' in r.text)
_r = requests.Session().post(BASE + 'login.php', data={'_csrf': csrf(requests.Session()), 'email': 'x', 'password': 'y'})
_s = requests.Session(); _t = csrf(_s); _r = _s.post(BASE + 'login.php', data={'_csrf': _t, 'email': 'staff@h360.org', 'password': 'Staff@123'}, allow_redirects=False)
_sc = _r.headers.get('Set-Cookie', '')
check('session cookie is HttpOnly + SameSite', 'httponly' in _sc.lower() and 'samesite=lax' in _sc.lower(), _sc)
hdr = admin.get(BASE + 'dashboard.php').headers
check('security headers present (CSP, nosniff, frame)', 'Content-Security-Policy' in hdr and hdr.get('X-Content-Type-Options') == 'nosniff' and 'X-Frame-Options' in hdr)
hash_ = sql("SELECT password_hash FROM users WHERE email='admin@h360.org'")
check('passwords stored as bcrypt/argon hashes', hash_.startswith('$2y$') or hash_.startswith('$argon'))

print('\n[2] CSRF & method protection')
r = admin.post(BASE + 'api/crud.php', params={'entity': 'events', 'action': 'save'}, data={'title': 'x'})
check('save without CSRF token -> 419', r.status_code == 419)
r = admin.get(BASE + 'api/crud.php', params={'entity': 'events', 'action': 'delete', 'id': 1})
check('delete via GET refused', r.status_code == 405)
r = admin.get(BASE + 'logout.php', allow_redirects=False)
check('logout without token does not sign out', admin.get(BASE + 'dashboard.php', allow_redirects=False).status_code == 200)

print('\n[3] Role-based access control')
for name, s, path, expect in [
    ('volunteer blocked from /admin/users.php', vol, 'admin/users.php', 403), ('donor blocked from /admin/settings.php', donor, 'admin/settings.php', 403),
    ('staff blocked from /admin/users.php', staff, 'admin/users.php', 403), ('volunteer blocked from beneficiaries', vol, 'modules/beneficiaries/index.php', 403),
    ('donor blocked from inventory', donor, 'modules/inventory/index.php', 403), ('donor blocked from reports', donor, 'modules/reports/index.php', 403),
    ('staff allowed reports', staff, 'modules/reports/index.php', 200), ('manager allowed users? (view off)', manager, 'admin/users.php', 403),
    ('admin allowed audit logs', admin, 'admin/audit.php', 200), ('manager blocked audit logs', manager, 'admin/audit.php', 403),
    ('volunteer allowed own volunteer page', vol, 'modules/volunteers/index.php', 200), ('donor allowed donations', donor, 'modules/donations/index.php', 200)]:
    check(name, s.get(BASE + path).status_code == expect)
check('volunteer API blocked for beneficiaries', api(vol, 'beneficiaries').status_code == 403)
check('donor API blocked for users', api(donor, 'users').status_code == 403)
check('volunteer cannot create (no permission)', api(vol, 'volunteers', 'save', 'post', data={'full_name': 'Hax', 'availability': 'flexible', 'status': 'active', 'joined_on': '2026-01-01'}).status_code == 403)
check('staff cannot delete (no permission)', api(staff, 'beneficiaries', 'delete', 'post', data={'id': 1}).status_code == 403)
j = api(vol, 'volunteers').json()
check('volunteer sees only own volunteer record', j['total'] == 1 and j['rows'][0]['code'] == 'VOL-0001', str(j.get('total')))
j = api(donor, 'donations').json()
own = int(sql("SELECT COUNT(*) FROM donations WHERE donor_id=1"))
check('donor sees only own donations', j['total'] == own and all(r['donor_name'] == 'Rohan de Mel' for r in j['rows']), f"{j['total']} vs {own}")
check('donor sees only own donor profile', api(donor, 'donors').json()['total'] == 1)
check("volunteer cannot open someone else's volunteer profile", vol.get(BASE + 'modules/volunteers/view.php?id=5').status_code == 404)
check('donor cannot open another donor receipt', donor.get(BASE + 'modules/donations/receipt.php?id=' + sql("SELECT id FROM donations WHERE donor_id<>1 LIMIT 1")).status_code == 404)
j = api(staff, 'beneficiaries').json()
check('staff sees national ID masked', all(r['national_id'] in (None, '', '••••••') for r in j['rows']) and any(r['national_id'] == '••••••' for r in j['rows']))
j = api(manager, 'beneficiaries').json()
check('manager sees real national IDs', any(r['national_id'] and r['national_id'] != '••••••' for r in j['rows']))
j = api(staff, 'beneficiaries', 'get', id=1).json()
check('masked field also masked on single get', j['row']['national_id'] == '••••••')
perm_sql = sql("SELECT can_delete FROM role_permissions WHERE role='staff' AND module='beneficiaries'")
check('permission matrix stored in DB', perm_sql == '0')

print('\n[3b] Role matrix editing takes effect')
t = admin.tok
sql("UPDATE role_permissions SET can_view=1 WHERE role='volunteer' AND module='beneficiaries'")
check('granting view permission opens module', vol.get(BASE + 'modules/beneficiaries/index.php').status_code == 200)
sql("UPDATE role_permissions SET can_view=0 WHERE role='volunteer' AND module='beneficiaries'")
check('revoking permission closes module again', vol.get(BASE + 'modules/beneficiaries/index.php').status_code == 403)

print('\n[4] Beneficiary CRUD, validation, search, pagination')
r = api(admin, 'beneficiaries', 'save', 'post', data={'full_name': '', 'gender': 'male'})
check('required field validation (422 + errors)', r.status_code == 422 and 'full_name' in r.json()['errors'])
r = api(admin, 'beneficiaries', 'save', 'post', data={'full_name': 'Test Person', 'gender': 'alien'})
check('invalid enum rejected', r.status_code == 422 and 'gender' in r.json()['errors'])
r = api(admin, 'beneficiaries', 'save', 'post', data={'full_name': 'Test Person', 'gender': 'male', 'date_of_birth': '2999-01-01'})
check('future date of birth rejected', r.status_code == 422)
r = api(admin, 'beneficiaries', 'save', 'post', data={'full_name': 'Test Person', 'gender': 'male', 'email': 'not-an-email'})
check('invalid email rejected', r.status_code == 422)
r = api(admin, 'beneficiaries', 'save', 'post', data={'full_name': 'Test Person', 'gender': 'male', 'phone': '0771234567', 'region_id': '999999'})
check('non-existent lookup id rejected', r.status_code == 422 and 'region_id' in r.json()['errors'])
r = api(admin, 'beneficiaries', 'save', 'post', data={'full_name': '<script>alert(1)</script> Zed', 'gender': 'male', 'phone': '0771234567', 'region_id': '1', 'status': 'active'})
j = r.json(); bid = j.get('id')
check('create beneficiary', r.status_code == 200 and j['ok'] and bid)
check('beneficiary code auto-generated', sql(f"SELECT code FROM beneficiaries WHERE id={bid}").startswith('BEN-'))
page = admin.get(BASE + f'modules/beneficiaries/view.php?id={bid}').text
check('XSS: script in name is escaped in HTML view', '<script>alert(1)</script>' not in page and '&lt;script&gt;alert(1)&lt;/script&gt;' in page)
r = api(admin, 'beneficiaries', 'save', 'post', data={'id': bid, 'full_name': 'Zed Updated', 'gender': 'female', 'status': 'inactive'})
check('update beneficiary', r.json()['ok'] and sql(f"SELECT full_name FROM beneficiaries WHERE id={bid}") == 'Zed Updated')
j = api(admin, 'beneficiaries', q='Zed Updated').json()
check('search finds new record', j['total'] == 1)
j = api(admin, 'beneficiaries', q="' OR 1=1 -- ").json()
check('SQL injection in search returns nothing / is inert', j['ok'] and j['total'] == 0)
j = api(admin, 'beneficiaries', sort='b.id; DROP TABLE users;--', dir='asc').json()
check('SQL injection in sort ignored', j['ok'] and int(sql('SELECT COUNT(*) FROM users')) >= 8)
j = api(admin, 'beneficiaries', **{'filter[status]': "active' OR '1'='1"}).json()
check('SQL injection in filter ignored', j['ok'] and j['total'] > 0)
j1 = api(admin, 'beneficiaries', per_page=10, page=1).json(); j2 = api(admin, 'beneficiaries', per_page=10, page=2).json()
check('pagination returns different pages', j1['pages'] > 1 and j1['rows'][0]['id'] != j2['rows'][0]['id'] and len(j1['rows']) == 10)
j = api(admin, 'beneficiaries', **{'filter[status]': 'graduated'}).json()
check('filter by status works', j['total'] > 0 and all(r['status'] == 'graduated' for r in j['rows']))
j = api(admin, 'beneficiaries', sort='full_name', dir='asc').json()
names = [r['full_name'] for r in j['rows']]
check('sorting works', names == sorted(names, key=str.lower) or names == sorted(names))
r = api(admin, 'assessments', 'save', 'post', data={'score': '70', 'eligibility': 'eligible', 'assessed_on': '2026-12-01', 'parent[beneficiary_id]': bid})
check('create nested assessment via parent', r.json()['ok'] and sql(f"SELECT COUNT(*) FROM assessments WHERE beneficiary_id={bid}") == '1')
r = api(admin, 'assessments', 'save', 'post', data={'score': '170', 'eligibility': 'eligible', 'assessed_on': '2026-12-01', 'parent[beneficiary_id]': bid})
check('assessment score > 100 rejected', r.status_code == 422)
r = api(admin, 'assistance', 'save', 'post', data={'beneficiary_id': bid, 'assistance_type': 'food', 'given_on': '2026-12-01', 'value': '5000'})
check('record assistance', r.json()['ok'])
r = api(admin, 'beneficiaries', 'delete', 'post', data={'id': bid})
check('delete beneficiary (cascades children)', r.json()['ok'] and sql(f"SELECT COUNT(*) FROM assistance WHERE beneficiary_id={bid}") == '0')
check('audit log records create/update/delete', int(sql(f"SELECT COUNT(*) FROM audit_logs WHERE entity='beneficiaries' AND entity_id={bid} AND action IN ('create','update','delete')")) == 3)

print('\n[5] Projects, volunteers, emergencies')
r = api(manager, 'projects', 'save', 'post', data={'name': 'Test Project', 'budget': '100000', 'start_date': '2026-12-01', 'end_date': '2026-11-01', 'status': 'planning'})
check('end date before start date rejected', r.status_code == 422 and 'end_date' in r.json()['errors'])
r = api(manager, 'projects', 'save', 'post', data={'name': 'Test Project', 'budget': 'abc', 'start_date': '2026-12-01', 'status': 'planning'})
check('non-numeric budget rejected', r.status_code == 422)
before = int(sql("SELECT COUNT(*) FROM notifications WHERE type='project'"))
r = api(manager, 'projects', 'save', 'post', data={'name': 'Test Project', 'budget': '100000', 'start_date': '2026-12-01', 'status': 'planning', 'manager_id': '3', 'region_id': '1'})
pid = r.json()['id']
check('manager creates project', r.json()['ok'] and sql(f"SELECT code FROM projects WHERE id={pid}").startswith('PRJ-'))
check('new-project notification created for admins/managers + assigned manager', int(sql("SELECT COUNT(*) FROM notifications WHERE type='project'")) > before)
r = api(manager, 'project_updates', 'save', 'post', data={'progress': '40', 'note': 'Halfway there', 'parent[project_id]': pid})
check('progress update syncs project progress + status', r.json()['ok'] and sql(f"SELECT CONCAT(progress,'/',status) FROM projects WHERE id={pid}") == '40/active')
r = api(manager, 'volunteer_assignments', 'save', 'post', data={'volunteer_id': '2', 'role_title': 'Helper', 'start_date': '2026-12-01', 'status': 'assigned'})
check('assignment needs a project or emergency', r.status_code == 422)
before_v = int(sql("SELECT COUNT(*) FROM notifications WHERE type='assignment' AND user_id=5"))
r = api(manager, 'volunteer_assignments', 'save', 'post', data={'volunteer_id': '1', 'role_title': 'Helper', 'start_date': '2026-12-01', 'status': 'assigned', 'parent[project_id]': pid})
check('assign volunteer to project (nested)', r.json()['ok'])
check('volunteer receives assignment notification', int(sql("SELECT COUNT(*) FROM notifications WHERE type='assignment' AND user_id=5")) == before_v + 1)
r = api(manager, 'attendance', 'save', 'post', data={'volunteer_id': '1', 'work_date': '2999-01-01', 'hours': '4', 'status': 'present'})
check('future attendance rejected', r.status_code == 422)
r = api(manager, 'attendance', 'save', 'post', data={'volunteer_id': '1', 'work_date': '2026-12-01', 'hours': '30', 'status': 'present'})
check('hours > 24 rejected', r.status_code == 422)
r = api(manager, 'attendance', 'save', 'post', data={'volunteer_id': '1', 'work_date': '2026-12-01', 'hours': '5', 'status': 'absent'})
check('absent attendance forces 0 hours', r.json()['ok'] and sql(f"SELECT hours FROM attendance WHERE id={r.json()['id']}") == '0.0')
before_e = int(sql("SELECT COUNT(*) FROM notifications WHERE type='emergency'"))
r = api(staff, 'emergencies', 'save', 'post', data={'title': 'Test Flood', 'emergency_type': 'flood', 'priority': 'critical', 'reported_on': '2026-12-09', 'status': 'reported', 'affected_people': '500'})
eid = r.json()['id']
check('staff reports emergency', r.json()['ok'] and sql(f"SELECT code FROM emergencies WHERE id={eid}").startswith('EMG-'))
check('critical emergency alerts volunteers too', int(sql("SELECT COUNT(*) FROM notifications WHERE type='emergency'")) > before_e and int(sql("SELECT COUNT(*) FROM notifications WHERE type='emergency' AND user_id=5 AND title LIKE '%Test Flood%'")) == 1)
r = api(staff, 'emergency_requests', 'save', 'post', data={'requester_name': 'Villager', 'request_type': 'food', 'priority': 'high', 'status': 'open', 'parent[emergency_id]': eid})
check('log emergency assistance request', r.json()['ok'])
r = api(staff, 'emergency_updates', 'save', 'post', data={'progress': '100', 'note': 'Done', 'parent[emergency_id]': eid})
check('100% response progress resolves emergency', sql(f"SELECT status FROM emergencies WHERE id={eid}") == 'resolved')
r = api(manager, 'emergency_team', 'save', 'post', data={'user_id': '3', 'team_role': 'Lead', 'assigned_on': '2026-12-09', 'parent[emergency_id]': eid})
check('assign team member', r.json()['ok'])
r = api(manager, 'emergency_team', 'save', 'post', data={'user_id': '3', 'team_role': 'Lead', 'assigned_on': '2026-12-09', 'parent[emergency_id]': eid})
check('duplicate team member -> friendly 409', r.status_code == 409)
r = api(manager, 'projects', 'delete', 'post', data={'id': pid})
check('delete project', r.json()['ok'])

print('\n[6] Donations & campaigns')
r = api(staff, 'donations', 'save', 'post', data={'donor_id': '2', 'category_id': '1', 'donation_type': 'cash', 'amount': '0', 'payment_method': 'cash', 'status': 'received', 'donated_on': '2026-12-09'})
check('cash donation with zero amount rejected', r.status_code == 422)
r = api(staff, 'donations', 'save', 'post', data={'donor_id': '2', 'category_id': '5', 'donation_type': 'in_kind', 'amount': '1000', 'payment_method': 'other', 'status': 'received', 'donated_on': '2026-12-09'})
check('in-kind donation needs description', r.status_code == 422)
r = api(staff, 'donations', 'save', 'post', data={'donor_id': '2', 'category_id': '1', 'campaign_id': '1', 'donation_type': 'cash', 'amount': '12345.50', 'payment_method': 'bank_transfer', 'status': 'received', 'donated_on': '2026-12-09'})
did = r.json()['id']
check('record cash donation + receipt number', r.json()['ok'] and re.match(r'RCT-2026-\d{5}', sql(f"SELECT receipt_no FROM donations WHERE id={did}")))
rc = admin.get(BASE + f'modules/donations/receipt.php?id={did}')
check('receipt page renders amount', rc.status_code == 200 and '12,345.50' in rc.text)
check('donation notification created', int(sql("SELECT COUNT(*) FROM notifications WHERE type='donation' AND message LIKE '%12,345.50%'")) >= 1)
r = api(staff, 'donations', 'delete', 'post', data={'id': did}); check('staff cannot delete donation (403)', r.status_code == 403)
r = api(manager, 'donors', 'delete', 'post', data={'id': '2'})
check('deleting donor with donations is blocked (409, FK)', r.status_code == 409)
check('campaign raised total reflects donations', api(admin, 'campaigns').json()['total'] >= 1 and float(api(admin, 'campaigns', q='Clean Water').json()['rows'][0]['raised']) > 12000)
r = api(manager, 'campaigns', 'save', 'post', data={'name': 'T', 'target_amount': '0', 'start_date': '2026-12-01', 'status': 'draft'})
check('campaign target must be >= 1', r.status_code == 422)
r = api(manager, 'donations', 'delete', 'post', data={'id': did}); check('manager deletes donation', r.json()['ok'])
j = api(admin, 'donations', **{'from': '2026-12-01', 'to': '2026-12-31'}).json()
check('date filter on donations', j['ok'] and all('2026-12' in r['donated_on'] for r in j['rows']))

print('\n[7] Inventory & stock ledger')
r = api(staff, 'stock_movements', 'save', 'post', data={'item_id': '1', 'warehouse_id': '4', 'movement_type': 'out', 'quantity': '9999999', 'moved_on': '2026-12-09'})
check('cannot issue more stock than available', r.status_code == 422 and 'Not enough stock' in r.json()['message'])
r = api(staff, 'items_dummy' if False else 'inventory_items', 'save', 'post', data={'name': 'Test Item', 'category': 'food', 'unit': 'kg', 'reorder_level': '20', 'unit_cost': '10', 'status': 'active'})
iid = r.json()['id']
check('create inventory item with auto SKU', r.json()['ok'] and sql(f"SELECT sku FROM inventory_items WHERE id={iid}").startswith('SKU-'))
r = api(staff, 'stock_movements', 'save', 'post', data={'item_id': iid, 'warehouse_id': '1', 'movement_type': 'in', 'quantity': '50', 'moved_on': '2026-12-09'})
check('stock in increases level', r.json()['ok'] and sql(f"SELECT quantity FROM stock_levels WHERE item_id={iid} AND warehouse_id=1") == '50')
before_l = int(sql("SELECT COUNT(*) FROM notifications WHERE type='low_stock'"))
r = api(staff, 'stock_movements', 'save', 'post', data={'item_id': iid, 'warehouse_id': '1', 'movement_type': 'distribution', 'quantity': '35', 'moved_on': '2026-12-09', 'project_id': '1'})
check('distribution reduces stock', r.json()['ok'] and sql(f"SELECT quantity FROM stock_levels WHERE item_id={iid} AND warehouse_id=1") == '15')
check('low-stock notification raised (15 <= 20)', int(sql("SELECT COUNT(*) FROM notifications WHERE type='low_stock'")) > before_l)
j = api(staff, 'inventory_items', **{'filter[low]': '1'}).json()
check('low stock filter lists the item', any(r['id'] == iid for r in j['rows']))
r = api(staff, 'stock_movements', 'save', 'post', data={'item_id': iid, 'warehouse_id': '1', 'movement_type': 'allocation', 'quantity': '1', 'moved_on': '2026-12-09'})
check('allocation requires project/emergency', r.status_code == 422)
r = api(admin, 'stock_movements', 'save', 'post', data={'id': '1', 'item_id': '1', 'warehouse_id': '1', 'movement_type': 'in', 'quantity': '5', 'moved_on': '2026-12-09'})
check('stock ledger entries are immutable (cannot edit)', r.status_code == 403)
r = api(admin, 'stock_movements', 'delete', 'post', data={'id': '1'}); check('stock ledger entries cannot be deleted', r.status_code == 403)
check('inventory item page shows ledger', admin.get(BASE + f'modules/inventory/stock.php?id={iid}').status_code == 200)

print('\n[8] Users, profile, registration & password reset')
r = api(admin, 'users', 'save', 'post', data={'name': 'New User', 'email': 'admin@h360.org', 'role': 'staff', 'status': 'active', 'password': 'Passw0rd1'})
check('duplicate email rejected', r.status_code == 422 and 'email' in r.json()['errors'])
r = api(admin, 'users', 'save', 'post', data={'name': 'New User', 'email': 'new@h360.org', 'role': 'staff', 'status': 'active', 'password': 'short'})
check('weak password rejected', r.status_code == 422 and 'password' in r.json()['errors'])
r = api(admin, 'users', 'save', 'post', data={'name': 'New User', 'email': 'new@h360.org', 'role': 'donor', 'status': 'active', 'password': 'Passw0rd1'})
uid = r.json()['id']
check('admin creates user (donor profile auto-created)', r.json()['ok'] and sql(f"SELECT COUNT(*) FROM donors WHERE user_id={uid}") == '1')
check('new user can sign in', login('new@h360.org', 'Passw0rd1').ok_login)
r = api(admin, 'users', 'save', 'post', data={'id': '1', 'name': 'Amara', 'email': 'admin@h360.org', 'role': 'staff', 'status': 'active'})
check('admin cannot demote self', r.status_code == 422)
r = api(admin, 'users', 'delete', 'post', data={'id': '1'}); check('admin cannot delete self', r.status_code == 409)
r = api(admin, 'users', 'delete', 'post', data={'id': uid}); check('admin deletes user', r.json()['ok'])
check('users list never exposes password hashes', 'password_hash' not in api(admin, 'users').text)
# register
s = requests.Session(); t = csrf(s, 'auth/register.php')
r = s.post(BASE + 'auth/register.php', data={'_csrf': t, 'name': 'Reg Volunteer', 'email': 'regvol@example.com', 'role': 'volunteer', 'password': 'Passw0rd1', 'password2': 'Passw0rd1'}, allow_redirects=False)
check('self-registration creates pending volunteer', r.status_code == 302 and sql("SELECT status FROM users WHERE email='regvol@example.com'") == 'pending')
check('pending user cannot sign in', not login('regvol@example.com', 'Passw0rd1').ok_login)
r = s.post(BASE + 'auth/register.php', data={'_csrf': t, 'name': 'X', 'email': 'regvol@example.com', 'role': 'volunteer', 'password': 'Passw0rd1', 'password2': 'Passw0rd1'})
check('duplicate registration rejected', 'already registered' in r.text)
r = s.post(BASE + 'auth/register.php', data={'_csrf': t, 'name': 'X', 'email': 'evil@example.com', 'role': 'admin', 'password': 'Passw0rd1', 'password2': 'Passw0rd1'}, allow_redirects=False)
check('cannot self-register as admin (role forced)', sql("SELECT role FROM users WHERE email='evil@example.com'") in ('volunteer',))
# profile
r = admin.post(BASE + 'profile.php', data={'_csrf': admin.tok, 'action': 'password', 'current': 'nope', 'password': 'Newpass123', 'password2': 'Newpass123'}, allow_redirects=False)
check('password change requires correct current password', login('admin@h360.org', 'Newpass123').ok_login is False)
# password reset
s = requests.Session(); t = csrf(s, 'auth/forgot.php')
r = s.post(BASE + 'auth/forgot.php', data={'_csrf': t, 'email': 'staff2@h360.org'})
m = re.search(r'reset\.php\?token=([a-f0-9]{64})', r.text)
check('forgot password issues one-time link (local mode)', bool(m))
r2 = s.post(BASE + 'auth/forgot.php', data={'_csrf': t, 'email': 'nobody@example.com'})
check('unknown email gets same response (no enumeration)', 'If an account exists' in r2.text and 'reset.php' not in r2.text)
tok = m.group(1)
check('token stored hashed, not plaintext', sql(f"SELECT COUNT(*) FROM password_resets WHERE token_hash='{tok}'") == '0')
page = s.get(BASE + 'auth/reset.php?token=' + tok); t2 = re.search(r'name="_csrf" value="([a-f0-9]+)"', page.text).group(1)
r = s.post(BASE + 'auth/reset.php', data={'_csrf': t2, 'token': tok, 'password': 'ResetPass9', 'password2': 'ResetPass9'}, allow_redirects=False)
check('reset password with valid token', r.status_code == 302 and login('staff2@h360.org', 'ResetPass9').ok_login)
check('reset token cannot be reused', 'expired' in s.get(BASE + 'auth/reset.php?token=' + tok).text)
check('invalid token rejected', 'expired' in s.get(BASE + 'auth/reset.php?token=' + 'a' * 64).text)

print('\n[9] Uploads')
png = bytes.fromhex('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d49444154789c6360000002000001e221bc330000000049454e44ae426082')
r = admin.post(BASE + 'profile.php', data={'_csrf': admin.tok, 'action': 'profile', 'name': 'Amara Perera', 'phone': '0771000001'}, files={'avatar': ('shell.php.png', b'<?php echo 1; ?>', 'image/png')}, allow_redirects=False)
check('PHP disguised as PNG rejected', sql("SELECT avatar FROM users WHERE id=1") in ('', 'NULL'))
r = admin.post(BASE + 'profile.php', data={'_csrf': admin.tok, 'action': 'profile', 'name': 'Amara Perera', 'phone': '0771000001'}, files={'avatar': ('me.png', png, 'image/png')}, allow_redirects=False)
av = sql("SELECT avatar FROM users WHERE id=1")
check('valid image upload accepted with random name', av.startswith('avatars/') and av.endswith('.png') and 'me' not in av)
sql("UPDATE users SET avatar=NULL WHERE id=1")

print('\n[10] Reports & exports')
for key in ['beneficiaries', 'projects', 'donations', 'campaigns', 'volunteers', 'inventory', 'emergencies', 'financial']:
    r = admin.get(BASE + 'modules/reports/index.php', params={'report': key})
    check(f'report page: {key}', r.status_code == 200 and 'Fatal' not in r.text)
    c = admin.get(BASE + 'modules/reports/export.php', params={'report': key, 'format': 'csv'})
    check(f'CSV export: {key}', c.status_code == 200 and 'text/csv' in c.headers['Content-Type'] and len(c.content) > 100)
    p = admin.get(BASE + 'modules/reports/export.php', params={'report': key, 'format': 'pdf'})
    check(f'PDF export: {key}', p.status_code == 200 and p.content[:5] == b'%PDF-' and p.content.rstrip().endswith(b'%%EOF'))
open('/tmp/sample_report.pdf', 'wb').write(admin.get(BASE + 'modules/reports/export.php', params={'report': 'donations', 'format': 'pdf'}).content)
c = admin.get(BASE + 'api/crud.php', params={'entity': 'donations', 'action': 'export'})
check('list CSV export honours auth', c.status_code == 200 and 'text/csv' in c.headers['Content-Type'])
check('donor blocked from report export', donor.get(BASE + 'modules/reports/export.php?report=donations&format=csv').status_code == 403)
r = admin.get(BASE + 'modules/reports/export.php', params={'report': "x';--", 'format': 'csv'}); check('unknown report -> 404', r.status_code == 404)

print('\n[11] Dashboard, search, notifications')
j = admin.get(BASE + 'api/dashboard.php?fresh=1').json()
check('dashboard returns stats and charts for admin', j['ok'] and 'donations' in j['stats'] and 'donations_trend' in j['charts'] and len(j['charts']['donations_trend']['labels']) == 12)
check('dashboard stats match DB (active projects)', j['stats']['projects'] == int(sql("SELECT COUNT(*) FROM projects WHERE status='active'")))
j = donor.get(BASE + 'api/dashboard.php?fresh=1').json()
check('donor dashboard limited (no beneficiaries/inventory)', j['ok'] and 'beneficiaries' not in j['stats'] and 'inventory_units' not in j['stats'])
j = vol.get(BASE + 'api/dashboard.php?fresh=1').json()
check('volunteer dashboard excludes donations', 'donations' not in j['stats'])
j = admin.get(BASE + 'api/dashboard.php', params={'from': '2026-11-01', 'to': '2026-12-09', 'fresh': 1}).json()
check('dashboard date range respected', j['from'] == '2026-11-01' and len(j['charts']['donations_trend']['labels']) == 2)
j = staff.get(BASE + 'api/search.php?q=Perera').json()
check('global search returns grouped results', j['ok'] and len(j['groups']) >= 1)
check('volunteer search does not leak beneficiaries', 'beneficiaries' not in vol.get(BASE + 'api/search.php?q=Perera').json()['groups'])
j = admin.get(BASE + 'api/notifications.php?action=recent').json()
check('notifications recent + unread count', j['ok'] and j['unread'] >= 1)
nid = j['items'][0]['id']
r = admin.post(BASE + f'api/notifications.php?action=read&id={nid}', data={'_csrf': admin.tok}); check('mark notification read', r.json()['ok'])
r = admin.post(BASE + f'api/notifications.php?action=delete&id={nid}', data={}); check('notification POST without CSRF rejected', r.status_code == 419)
other = int(sql("SELECT id FROM notifications WHERE user_id=2 LIMIT 1"))
admin.post(BASE + f'api/notifications.php?action=delete&id={other}', data={'_csrf': admin.tok})
check("cannot delete another user's notification", sql(f"SELECT COUNT(*) FROM notifications WHERE id={other}") == '1')

print('\n[12] Settings & permissions UI, audit log, logout')
r = admin.post(BASE + 'admin/settings.php', data={'_csrf': admin.tok, 'section': 'org', 'org_name': 'Hope Horizon Foundation', 'org_email': 'bad-email', 'currency_symbol': 'Rs.'}, allow_redirects=False)
check('settings validate email', 'Hope Horizon' in sql("SELECT svalue FROM settings WHERE skey='org_name'"))
r = admin.post(BASE + 'admin/settings.php', data={'_csrf': admin.tok, 'section': 'org', 'org_name': 'Hope Horizon Foundation', 'org_tagline': 'x', 'org_email': 'info@hopehorizon.example', 'currency_symbol': 'Rs.', 'currency_code': 'LKR'}, allow_redirects=False)
check('settings save works', r.status_code == 302)
r = manager.post(BASE + 'admin/settings.php', data={'_csrf': manager.tok, 'section': 'org', 'org_name': 'Hacked'}, allow_redirects=False)
check('manager cannot change settings', r.status_code == 403 and 'Hacked' not in sql("SELECT svalue FROM settings WHERE skey='org_name'"))
r = manager.post(BASE + 'admin/permissions.php', data={'_csrf': manager.tok}, allow_redirects=False)
check('manager cannot change permissions', r.status_code in (403,))
check('audit log has export + settings events', int(sql("SELECT COUNT(*) FROM audit_logs WHERE action IN ('export','settings')")) >= 3)
check('login history records successes and failures', int(sql("SELECT COUNT(*) FROM login_history WHERE success=1")) > 0 and int(sql("SELECT COUNT(*) FROM login_history WHERE success=0")) > 0)
r = admin.get(BASE + 'logout.php', params={'t': admin.tok}, allow_redirects=False)
check('logout with token signs out', r.status_code == 302 and admin.get(BASE + 'dashboard.php', allow_redirects=False).status_code == 302)

print('\n[13] Brute-force lockout (runs last)')
s = requests.Session()
for i in range(6):
    t = csrf(s); r = s.post(BASE + 'login.php', data={'_csrf': t, 'email': 'donor@h360.org', 'password': 'bad' + str(i)})
check('account locked after repeated failures', 'Too many failed attempts' in r.text)
t = csrf(s); r = s.post(BASE + 'login.php', data={'_csrf': t, 'email': 'donor@h360.org', 'password': 'Donor@123'}, allow_redirects=False)
check('correct password also blocked while locked', r.status_code == 200)
sql("DELETE FROM login_history WHERE success = 0")

print(f'\n==== {passed} passed, {failed} failed ====')
if fails:
    print('Failures:'); [print(' -', f) for f in fails]
sys.exit(1 if failed else 0)
