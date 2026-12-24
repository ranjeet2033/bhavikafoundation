<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('employees');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 120);
$deptFilter = isset($_GET['dept']) && ctype_digit((string)$_GET['dept']) ? (int)$_GET['dept'] : 0;
$statusFilter = in_array($_GET['status'] ?? '', ['active', 'on_leave', 'inactive', 'terminated'], true) ? $_GET['status'] : '';
$typeFilter = in_array($_GET['type'] ?? '', ['full_time', 'part_time', 'contract', 'intern'], true) ? $_GET['type'] : '';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(e.full_name LIKE ? OR e.emp_code LIKE ? OR e.email LIKE ? OR e.phone LIKE ? OR e.designation LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like, $like);
}
if ($deptFilter > 0) {
    $where[] = 'e.department_id = ?';
    $params[] = $deptFilter;
}
if ($statusFilter !== '') {
    $where[] = 'e.status = ?';
    $params[] = $statusFilter;
}
if ($typeFilter !== '') {
    $where[] = 'e.employment_type = ?';
    $params[] = $typeFilter;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $expStmt = $pdo->prepare(
        "SELECT e.emp_code, e.full_name, e.email, e.phone, e.designation, d.name AS dept,
                e.employment_type, e.joining_date, e.work_location, e.salary_ctc, e.emergency_contact_name, e.emergency_contact_phone, e.status
         FROM employees e LEFT JOIN departments d ON d.id=e.department_id
         WHERE $whereSql
         ORDER BY e.id DESC"
    );
    $expStmt->execute($params);
    $rows = $expStmt->fetchAll();
    audit_log('employees_exported', 'employee');
    admin_export_csv(
        'employees_report_' . date('Ymd') . '.csv',
        ['Emp Code', 'Full Name', 'Email', 'Mobile', 'Designation', 'Department', 'Type', 'Joining Date', 'Location', 'Salary CTC', 'Emergency Contact', 'Emergency Phone', 'Status'],
        array_map('array_values', $rows)
    );
}

$adminActive = 'employees';
$adminHeading = 'Employee Management';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $empId = (int)($_POST['id'] ?? 0);
        $name = clean_str($_POST['full_name'] ?? '', 120);
        $email = strtolower(clean_str($_POST['email'] ?? '', 150));
        $phone = clean_str($_POST['phone'] ?? '', 30);
        $desig = clean_str($_POST['designation'] ?? '', 120);
        $deptId = (int)($_POST['department_id'] ?? 0) ?: null;
        $empType = in_array($_POST['employment_type'] ?? '', ['full_time', 'part_time', 'contract', 'intern'], true) ? $_POST['employment_type'] : 'full_time';
        $joinDate = clean_str($_POST['joining_date'] ?? date('Y-m-d'), 20) ?: date('Y-m-d');
        $loc = clean_str($_POST['work_location'] ?? 'Haldwani, Uttarakhand', 150) ?: 'Haldwani, Uttarakhand';
        $ctc = max(0.0, (float)($_POST['salary_ctc'] ?? 0));
        $blood = clean_str($_POST['blood_group'] ?? '', 10);
        $address = clean_str($_POST['address'] ?? '', 500);
        $emName = clean_str($_POST['emergency_contact_name'] ?? '', 120);
        $emPhone = clean_str($_POST['emergency_contact_phone'] ?? '', 30);
        $empStatus = in_array($_POST['status'] ?? '', ['active', 'on_leave', 'inactive', 'terminated'], true) ? $_POST['status'] : 'active';

        $photoPath = null;
        if (!empty($_FILES['photo']['name'])) {
            $up = upload_file_secure($_FILES['photo'], 'staff_photos', ['image/jpeg' => 'jpg', 'image/png' => 'png'], 3 * 1024 * 1024);
            if ($up['ok']) {
                $photoPath = $up['relative_path'];
            } else {
                flash_set('danger', 'Photo upload error: ' . $up['error']);
                header('Location: employees.php');
                exit;
            }
        }

        if ($name === '' || !valid_email($email) || !valid_phone($phone) || $desig === '') {
            flash_set('danger', 'Provide valid name, email, 10+ digit mobile number, and designation.');
        } elseif ($action === 'create') {
            $code = 'BWF-EMP-' . strtoupper(bin2hex(random_bytes(2)));
            try {
                $pdo->prepare(
                    'INSERT INTO employees (emp_code, department_id, full_name, email, phone, designation, employment_type, joining_date, work_location, salary_ctc, blood_group, address, emergency_contact_name, emergency_contact_phone, photo_path, status, updated_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$code, $deptId, $name, $email, $phone, $desig, $empType, $joinDate, $loc, $ctc, $blood ?: null, $address ?: null, $emName ?: null, $emPhone ?: null, $photoPath, $empStatus, (int)$adminUser['id']]);
                $newId = (int)$pdo->lastInsertId();
                record_employee_history($newId, 'created', 'Employee record created (' . $code . ')', ['designation' => $desig]);
                audit_log('employee_created', 'employee', $code, ['name' => $name]);
                flash_set('success', 'Employee added: ' . $code);
            } catch (Throwable $e) {
                flash_set('danger', 'Could not add employee (email may already exist).');
            }
        } elseif ($action === 'update' && $empId > 0) {
            try {
                if ($photoPath !== null) {
                    $pdo->prepare(
                        'UPDATE employees SET department_id=?, full_name=?, email=?, phone=?, designation=?, employment_type=?, joining_date=?, work_location=?, salary_ctc=?, blood_group=?, address=?, emergency_contact_name=?, emergency_contact_phone=?, photo_path=?, status=?, updated_by=? WHERE id=?'
                    )->execute([$deptId, $name, $email, $phone, $desig, $empType, $joinDate, $loc, $ctc, $blood ?: null, $address ?: null, $emName ?: null, $emPhone ?: null, $photoPath, $empStatus, (int)$adminUser['id'], $empId]);
                } else {
                    $pdo->prepare(
                        'UPDATE employees SET department_id=?, full_name=?, email=?, phone=?, designation=?, employment_type=?, joining_date=?, work_location=?, salary_ctc=?, blood_group=?, address=?, emergency_contact_name=?, emergency_contact_phone=?, status=?, updated_by=? WHERE id=?'
                    )->execute([$deptId, $name, $email, $phone, $desig, $empType, $joinDate, $loc, $ctc, $blood ?: null, $address ?: null, $emName ?: null, $emPhone ?: null, $empStatus, (int)$adminUser['id'], $empId]);
                }
                record_employee_history($empId, 'edited', 'Employee profile updated', ['designation' => $desig, 'status' => $empStatus]);
                audit_log('employee_updated', 'employee', $empId, ['name' => $name]);
                flash_set('success', 'Employee profile updated.');
            } catch (Throwable $e) {
                flash_set('danger', 'Update failed (duplicate email?).');
            }
        }
    } elseif ($action === 'set_status') {
        $id = (int)($_POST['id'] ?? 0);
        $newStatus = in_array($_POST['new_status'] ?? '', ['active', 'on_leave', 'inactive', 'terminated'], true) ? $_POST['new_status'] : 'inactive';
        $reason = clean_str($_POST['reason'] ?? 'Updated by HR', 255);
        if ($id > 0) {
            if (in_array($newStatus, ['inactive', 'terminated'], true)) {
                $pdo->prepare('UPDATE employees SET status=?, deactivated_at=NOW(), deactivated_reason=?, updated_by=? WHERE id=?')
                    ->execute([$newStatus, $reason, (int)$adminUser['id'], $id]);
            } else {
                $pdo->prepare('UPDATE employees SET status=?, deactivated_at=NULL, deactivated_reason=NULL, updated_by=? WHERE id=?')
                    ->execute([$newStatus, (int)$adminUser['id'], $id]);
            }
            record_employee_history($id, 'status_' . $newStatus, 'Status changed to ' . $newStatus . ($reason !== '' ? ' (' . $reason . ')' : ''));
            audit_log('employee_status_changed', 'employee', $id, ['status' => $newStatus, 'reason' => $reason]);
            flash_set('success', 'Employee status updated to ' . ucfirst(str_replace('_', ' ', $newStatus)) . '.');
        }
    } elseif ($action === 'issue_id') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $cardNo = 'BWF-EMP-' . date('Y') . '-' . random_int(1000, 9999);
            $qr = generate_qr_token(16);
            $pdo->prepare(
                'INSERT INTO id_cards (holder_type, holder_id, card_number, qr_token, issue_date, status, issued_by)
                 VALUES ("employee", ?, ?, ?, CURDATE(), "active", ?)'
            )->execute([$id, $cardNo, $qr, (int)$adminUser['id']]);
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, new_status, notes, performed_by) VALUES ("employee_id", ?, "issued", "active", "Employee ID card issued", ?)')
                ->execute([$cardNo, (int)$adminUser['id']]);
            record_employee_history($id, 'id_card_issued', 'Employee ID Card issued: ' . $cardNo);
            audit_log('employee_id_issued', 'id_card', $cardNo, ['employee_id' => $id]);
            flash_set('success', 'Employee ID Card issued: ' . $cardNo);
        }
    }
    header('Location: employees.php');
    exit;
}

$editEmp = null;
if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM employees WHERE id = ? LIMIT 1');
    $st->execute([(int)$_GET['edit']]);
    $editEmp = $st->fetch() ?: null;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM employees e WHERE $whereSql");
$cntStmt->execute($params);
$totalRows = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listStmt = $pdo->prepare("SELECT e.*, d.name AS dept_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id WHERE $whereSql ORDER BY e.id DESC LIMIT $perPage OFFSET $offset");
$listStmt->execute($params);
$employees = $listStmt->fetchAll();
$departments = $pdo->query('SELECT * FROM departments ORDER BY name ASC')->fetchAll();

// KPI Counts
$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM employees')->fetchColumn();
$kpiActive = (int)$pdo->query('SELECT COUNT(*) FROM employees WHERE status = "active"')->fetchColumn();
$kpiLeaveOrInactive = (int)$pdo->query('SELECT COUNT(*) FROM employees WHERE status IN ("on_leave","inactive","terminated")')->fetchColumn();
$kpiDepts = count($departments);

$exportQuery = http_build_query(array_filter([
    'export' => 'csv',
    'q' => $search,
    'dept' => $deptFilter ?: null,
    'status' => $statusFilter ?: null,
    'type' => $typeFilter ?: null,
]));

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
.emp-avatar {
    width: 44px;
    height: 44px;
    object-fit: cover;
    object-position: top center;
    border: 2px solid #dcfce7;
}
</style>

<!-- KPI Summary Row -->
<div class="row g-3 mb-4 no-print">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#14532D;">
            <div class="d-flex align-items-start justify-content-between">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Total Employees</div>
                    <div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div>
                </div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-users"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex align-items-start justify-content-between">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Active Staff</div>
                    <div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiActive; ?></div>
                </div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-user-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex align-items-start justify-content-between">
                <div>
                    <div class="small text-muted fw-semibold mb-1">On Leave / Inactive</div>
                    <div class="fs-3 fw-bold text-warning lh-1"><?php echo $kpiLeaveOrInactive; ?></div>
                </div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-user-clock"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex align-items-start justify-content-between">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Departments</div>
                    <div class="fs-3 fw-bold text-primary lh-1"><?php echo $kpiDepts; ?></div>
                </div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-sitemap"></i></span>
            </div>
        </div>
    </div>
</div>

<?php if ($editEmp): ?>
    <!-- Highlighted Edit Employee Card -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 border-start border-4 border-success no-print">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-3">
                <img src="photo-proxy.php?emp=<?php echo (int)$editEmp['id']; ?>" alt="Photo" class="rounded-circle emp-avatar">
                <div>
                    <h2 class="h6 fw-bold mb-0">Edit Employee: <?php echo e($editEmp['full_name']); ?></h2>
                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?php echo e($editEmp['emp_code']); ?></span>
                </div>
            </div>
            <a href="employees.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Cancel Edit</a>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo (int)$editEmp['id']; ?>">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label small fw-bold">Full Name *</label><input type="text" name="full_name" class="form-control form-control-sm" value="<?php echo e($editEmp['full_name']); ?>" required></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Designation *</label><input type="text" name="designation" class="form-control form-control-sm" value="<?php echo e($editEmp['designation']); ?>" required></div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Department</label>
                    <select name="department_id" class="form-select form-select-sm">
                        <?php foreach ($departments as $dp): ?>
                            <option value="<?php echo (int)$dp['id']; ?>" <?php echo ((int)$editEmp['department_id']===(int)$dp['id'])?'selected':''; ?>><?php echo e($dp['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label small fw-bold">Email *</label><input type="email" name="email" class="form-control form-control-sm" value="<?php echo e($editEmp['email']); ?>" required></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Mobile *</label><input type="tel" name="phone" class="form-control form-control-sm" value="<?php echo e($editEmp['phone']); ?>" required></div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Employment Type</label>
                    <select name="employment_type" class="form-select form-select-sm">
                        <?php foreach (['full_time'=>'Full-Time','part_time'=>'Part-Time','contract'=>'Contract','intern'=>'Intern'] as $ek=>$el): ?>
                            <option value="<?php echo $ek; ?>" <?php echo ($editEmp['employment_type']===$ek)?'selected':''; ?>><?php echo $el; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <?php foreach (['active'=>'Active','on_leave'=>'On Leave','inactive'=>'Inactive','terminated'=>'Terminated'] as $sk=>$sl): ?>
                            <option value="<?php echo $sk; ?>" <?php echo ($editEmp['status']===$sk)?'selected':''; ?>><?php echo $sl; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label small fw-bold">Joining Date</label><input type="date" name="joining_date" class="form-control form-control-sm" value="<?php echo e($editEmp['joining_date']); ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Annual CTC (INR)</label><input type="number" step="0.01" name="salary_ctc" class="form-control form-control-sm" value="<?php echo e((string)$editEmp['salary_ctc']); ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Work Location</label><input type="text" name="work_location" class="form-control form-control-sm" value="<?php echo e($editEmp['work_location']); ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Blood Group</label><input type="text" name="blood_group" class="form-control form-control-sm" value="<?php echo e((string)$editEmp['blood_group']); ?>"></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Emergency Contact Name</label><input type="text" name="emergency_contact_name" class="form-control form-control-sm" value="<?php echo e((string)$editEmp['emergency_contact_name']); ?>"></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Emergency Phone</label><input type="tel" name="emergency_contact_phone" class="form-control form-control-sm" value="<?php echo e((string)$editEmp['emergency_contact_phone']); ?>"></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Update Photo (JPG/PNG)</label><input type="file" name="photo" class="form-control form-control-sm" accept="image/jpeg,image/png"></div>
                <div class="col-12"><label class="form-label small fw-bold">Address</label><textarea name="address" rows="2" class="form-control form-control-sm"><?php echo e((string)$editEmp['address']); ?></textarea></div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="employees.php" class="btn btn-sm btn-light rounded-pill px-3">Cancel</a>
                <button class="btn btn-sm btn-success fw-bold rounded-pill px-4" type="submit">Update Employee</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- Main Directory Card -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Employee Directory (<?php echo $totalRows; ?>)</h2>
            <small class="text-muted">Manage staff profiles, employment status, ID cards &amp; HR records</small>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="employees.php?<?php echo e($exportQuery); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
            <button onclick="window.print()" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fa-solid fa-print me-1"></i> Print / PDF</button>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                <i class="fa-solid fa-user-plus me-1"></i> Add Employee
            </button>
        </div>
    </div>

    <!-- Search & Filters -->
    <form method="GET" class="row g-2 mb-3 no-print bg-light p-2 rounded-3">
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Search name, code, email, phone..." value="<?php echo e($search); ?>">
            </div>
        </div>
        <div class="col-md-2">
            <select name="dept" class="form-select form-select-sm">
                <option value="0">All Departments</option>
                <?php foreach ($departments as $dp): ?>
                    <option value="<?php echo (int)$dp['id']; ?>" <?php echo $deptFilter===(int)$dp['id']?'selected':''; ?>><?php echo e($dp['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="type" class="form-select form-select-sm">
                <option value="">All Types</option>
                <?php foreach (['full_time'=>'Full-Time','part_time'=>'Part-Time','contract'=>'Contract','intern'=>'Intern'] as $tk=>$tl): ?>
                    <option value="<?php echo $tk; ?>" <?php echo $typeFilter===$tk?'selected':''; ?>><?php echo $tl; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <?php foreach (['active'=>'Active','on_leave'=>'On Leave','inactive'=>'Inactive','terminated'=>'Terminated'] as $sk=>$sl): ?>
                    <option value="<?php echo $sk; ?>" <?php echo $statusFilter===$sk?'selected':''; ?>><?php echo $sl; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
            <?php if ($search !== '' || $deptFilter > 0 || $statusFilter !== '' || $typeFilter !== ''): ?>
                <a href="employees.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($employees)): ?>
        <div class="text-center py-5">
            <div class="text-muted mb-2"><i class="fa-solid fa-users-slash fa-2x"></i></div>
            <h3 class="h6 fw-bold mb-1">No Employees Found</h3>
            <p class="small text-muted mb-3">
                <?php echo ($search !== '' || $deptFilter > 0 || $statusFilter !== '' || $typeFilter !== '')
                    ? 'No employee records match your current filters.'
                    : 'No employees have been added yet. Add your first employee to get started.'; ?>
            </p>
            <div class="d-flex justify-content-center gap-2">
                <?php if ($search !== '' || $deptFilter > 0 || $statusFilter !== '' || $typeFilter !== ''): ?>
                    <a href="employees.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Reset Filters</a>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                    <i class="fa-solid fa-user-plus me-1"></i> Add Employee
                </button>
            </div>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Employee</th>
                        <th>Role &amp; Department</th>
                        <th>Joining &amp; CTC</th>
                        <th>Status</th>
                        <th class="no-print text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $emp): ?>
                        <?php
                        $eid = (int)$emp['id'];
                        $badgeCls = match ($emp['status']) {
                            'active' => 'bg-success',
                            'on_leave' => 'bg-warning text-dark',
                            'terminated' => 'bg-danger',
                            default => 'bg-secondary',
                        };
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="photo-proxy.php?emp=<?php echo $eid; ?>" alt="<?php echo e($emp['full_name']); ?>" class="rounded-circle emp-avatar flex-shrink-0">
                                    <div class="small">
                                        <div class="fw-bold text-dark"><?php echo e($emp['full_name']); ?></div>
                                        <div class="text-muted">
                                            <span class="badge bg-light text-dark border"><?php echo e($emp['emp_code']); ?></span>
                                            <span class="ms-1"><?php echo e($emp['phone']); ?></span>
                                        </div>
                                        <div class="text-muted" style="font-size:0.78rem;"><?php echo e($emp['email']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold text-dark"><?php echo e($emp['designation']); ?></div>
                                <div class="text-muted"><?php echo e($emp['dept_name'] ?: 'Unassigned'); ?></div>
                                <span class="badge bg-light text-secondary border" style="font-size:0.7rem;"><?php echo e(ucwords(str_replace('_', ' ', $emp['employment_type']))); ?></span>
                            </td>
                            <td class="small">
                                <div><?php echo e(date('d M Y', strtotime($emp['joining_date']))); ?></div>
                                <div class="fw-semibold text-success">INR <?php echo number_format((float)$emp['salary_ctc'], 0); ?></div>
                            </td>
                            <td>
                                <span class="badge <?php echo $badgeCls; ?>"><?php echo e(ucwords(str_replace('_', ' ', $emp['status']))); ?></span>
                            </td>
                            <td class="no-print text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <a href="employee-profile.php?id=<?php echo $eid; ?>" class="btn btn-sm btn-outline-primary py-0 px-2" title="View 360 Profile & History">
                                        <i class="fa-solid fa-id-badge me-1"></i>Profile
                                    </a>
                                    <a href="employees.php?edit=<?php echo $eid; ?>" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Edit Details">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Issue a QR-verified Employee ID Card for <?php echo e($emp['full_name']); ?>?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="issue_id">
                                        <input type="hidden" name="id" value="<?php echo $eid; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2" title="Issue ID Card">
                                            <i class="fa-solid fa-id-card"></i>
                                        </button>
                                    </form>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-dark py-0 px-2 btn-status-modal"
                                            title="Change Status"
                                            data-bs-toggle="modal"
                                            data-bs-target="#statusModal"
                                            data-emp-id="<?php echo $eid; ?>"
                                            data-emp-name="<?php echo e($emp['full_name']); ?>"
                                            data-emp-status="<?php echo e($emp['status']); ?>">
                                        <i class="fa-solid fa-sliders"></i>
                                    </button>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="HR Letters & Payroll">
                                            HR
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end small shadow-sm">
                                            <li><a class="dropdown-item" href="offer-letters.php"><i class="fa-solid fa-file-signature me-2 text-success"></i>Offer Letters</a></li>
                                            <li><a class="dropdown-item" href="appointment-letters.php"><i class="fa-solid fa-file-contract me-2 text-primary"></i>Appointment Letters</a></li>
                                            <li><a class="dropdown-item" href="experience-certificates.php"><i class="fa-solid fa-award me-2 text-warning"></i>Experience Certs</a></li>
                                            <li><a class="dropdown-item" href="relieving-letters.php"><i class="fa-solid fa-file-export me-2 text-secondary"></i>Relieving Letters</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item" href="salary.php"><i class="fa-solid fa-indian-rupee-sign me-2 text-dark"></i>Salary Management</a></li>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="mt-3 no-print"><ul class="pagination pagination-sm justify-content-center mb-0">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="employees.php?<?php echo e(http_build_query(['q' => $search, 'dept' => $deptFilter, 'type' => $typeFilter, 'status' => $statusFilter, 'page' => $p])); ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Add Employee Modal -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1" aria-labelledby="addEmployeeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h5 fw-bold" id="addEmployeeModalLabel"><i class="fa-solid fa-user-plus text-success me-2"></i>Add New Employee</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label small fw-bold">Full Name *</label><input type="text" name="full_name" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Designation *</label><input type="text" name="designation" class="form-control form-control-sm" required></div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Department</label>
                            <select name="department_id" class="form-select form-select-sm">
                                <?php foreach ($departments as $dp): ?>
                                    <option value="<?php echo (int)$dp['id']; ?>"><?php echo e($dp['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Mobile (10+ digits) *</label><input type="tel" name="phone" class="form-control form-control-sm" required></div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Employment Type</label>
                            <select name="employment_type" class="form-select form-select-sm">
                                <option value="full_time">Full-Time</option>
                                <option value="part_time">Part-Time</option>
                                <option value="contract">Contract</option>
                                <option value="intern">Intern</option>
                            </select>
                        </div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Joining Date</label><input type="date" name="joining_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Annual CTC (INR)</label><input type="number" step="0.01" min="0" name="salary_ctc" class="form-control form-control-sm" value="0"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Work Location</label><input type="text" name="work_location" class="form-control form-control-sm" value="Haldwani, Uttarakhand"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Blood Group</label><input type="text" name="blood_group" class="form-control form-control-sm" placeholder="e.g. O+"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Emergency Contact Name</label><input type="text" name="emergency_contact_name" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Emergency Phone</label><input type="tel" name="emergency_contact_phone" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Photograph (JPG/PNG)</label><input type="file" name="photo" class="form-control form-control-sm" accept="image/jpeg,image/png"></div>
                        <div class="col-12"><label class="form-label small fw-bold">Address</label><textarea name="address" rows="2" class="form-control form-control-sm"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm btn-success fw-bold rounded-pill px-4" type="submit">Add Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Change Status Modal -->
<div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold" id="statusModalLabel">Update Employee Status</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="set_status">
                    <input type="hidden" name="id" id="statusEmpId" value="">
                    <p class="small text-muted mb-3">Employee: <strong id="statusEmpName" class="text-dark"></strong></p>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">New Status</label>
                        <select name="new_status" id="statusEmpSelect" class="form-select form-select-sm">
                            <option value="active">Active</option>
                            <option value="on_leave">On Leave</option>
                            <option value="inactive">Inactive</option>
                            <option value="terminated">Terminated</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold">Reason / Note</label>
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="e.g. Approved leave, resignation, contract end...">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold rounded-pill px-4">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-status-modal').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('statusEmpId').value = btn.getAttribute('data-emp-id');
        document.getElementById('statusEmpName').textContent = btn.getAttribute('data-emp-name');
        document.getElementById('statusEmpSelect').value = btn.getAttribute('data-emp-status');
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
