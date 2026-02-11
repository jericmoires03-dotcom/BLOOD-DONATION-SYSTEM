<?php
// DEBUG: show all errors (remove/disable after fixing)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Do NOT use mysqli_report strict here; we'll catch and print errors ourselves
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Staff') {
    header("Location: /login.php");
    exit;
}

// --- Ensure db.php exists and loads ---
$dbPath = __DIR__ . '/../db.php';
if (!file_exists($dbPath)) {
    http_response_code(500);
    echo "Configuration error: db.php is missing at " . htmlspecialchars($dbPath);
    exit;
}
require_once $dbPath;

// --- Validate $conn ---
if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    echo "Configuration error: \$conn is not defined or not a valid mysqli connection.";
    exit;
}
$conn->set_charset('utf8mb4');

// Helper to run a query and show a clear error if it fails
function q($conn, $sql) {
    $res = $conn->query($sql);
    if ($res === false) {
        echo "<pre style='color:red'>SQL ERROR:\n" . htmlspecialchars($conn->error) . "\nSQL:\n" . htmlspecialchars($sql) . "</pre>";
    }
    return $res;
}

// --- Table existence check (no prepared statements) ---
function tableExists($conn, $tableName) {
    $safe = $conn->real_escape_string($tableName);
    $sql  = "SHOW TABLES LIKE '{$safe}'";
    $result = q($conn, $sql);
    return ($result && $result->num_rows > 0);
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'assign_serial') {
            $request_id    = intval($_POST['request_id']);
            $request_type  = $_POST['request_type'];
            $serial_number = $conn->real_escape_string($_POST['serial_number']);
            $status        = $conn->real_escape_string($_POST['status']);
            $processed_by  = $_SESSION['user_id'];

            $success = false;

            if ($request_type === 'donor') {
                $sql = "
                    UPDATE donor_blood_request
                    SET serial_number = ?, status = ?, processed_by = ?, updated_at = NOW()
                    WHERE request_id = ?
                ";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    echo "<pre style='color:red'>Prepare failed: " . htmlspecialchars($conn->error) . "\nSQL:\n" . htmlspecialchars($sql) . "</pre>";
                } else {
                    $stmt->bind_param("ssii", $serial_number, $status, $processed_by, $request_id);
                    $success = $stmt->execute();
                    if (!$success) {
                        echo "<pre style='color:red'>Execute failed: " . htmlspecialchars($stmt->error) . "</pre>";
                    }
                }
            } elseif ($request_type === 'hospital') {
                $sql = "
                    UPDATE hospital_blood_request
                    SET serial_number = ?, status = ?, updated_at = NOW()
                    WHERE request_id = ?
                ";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    echo "<pre style='color:red'>Prepare failed: " . htmlspecialchars($conn->error) . "\nSQL:\n" . htmlspecialchars($sql) . "</pre>";
                } else {
                    $stmt->bind_param("ssi", $serial_number, $status, $request_id);
                    $success = $stmt->execute();
                    if (!$success) {
                        echo "<pre style='color:red'>Execute failed: " . htmlspecialchars($stmt->error) . "</pre>";
                    }
                }
            }

            if ($success) {
                header("Location: /config/dashboard/manage_blood_requests.php?success=Serial+number+assigned+successfully");
            } else {
                header("Location: /config/dashboard/manage_blood_requests.php?error=Failed+to+assign+serial+number");
            }
            exit;
        }
    }

    $donor_request_exists     = tableExists($conn, 'donor_blood_request');
    $hospital_request_exists  = tableExists($conn, 'hospital_blood_request');
    $hospital_partners_exists = tableExists($conn, 'hospital_partners');

    $filter_status = isset($_GET['status']) ? $_GET['status'] : '';
    $filter_type   = isset($_GET['type'])   ? $_GET['type']   : 'all';

    $donor_requests    = null;
    $hospital_requests = null;

    if ($donor_request_exists) {
        $query = "
            SELECT dr.*, u.name AS donor_name, u.email AS donor_email, u.contact_no AS donor_contact
            FROM donor_blood_request dr
            LEFT JOIN donors d ON dr.donor_id = d.donor_id
            LEFT JOIN users u ON d.user_id = u.user_id
            WHERE 1=1
        ";
        if (!empty($filter_status)) {
            $query .= " AND dr.status = '" . $conn->real_escape_string($filter_status) . "'";
        }
        $query .= "
            ORDER BY FIELD(dr.status, 'pending', 'approved', 'fulfilled', 'rejected'),
                     FIELD(dr.urgency, 'critical', 'urgent', 'normal'),
                     dr.created_at DESC
        ";
        $donor_requests = q($conn, $query);
    }

    if ($hospital_request_exists && $hospital_partners_exists) {
        $query = "
            SELECT hr.*, hp.hospital_name, hp.contact_no AS hospital_contact
            FROM hospital_blood_request hr
            LEFT JOIN hospital_partners hp ON hr.hospital_id = hp.hospital_id
            WHERE 1=1
        ";
        if (!empty($filter_status)) {
            $query .= " AND hr.status = '" . $conn->real_escape_string($filter_status) . "'";
        }
        $query .= "
            ORDER BY FIELD(hr.status, 'pending', 'accepted', 'in_transit', 'delivered', 'rejected'),
                     FIELD(hr.urgency, 'critical', 'urgent', 'normal'),
                     hr.created_at DESC
        ";
        $hospital_requests = q($conn, $query);
    }

    $success_message = isset($_GET['success']) ? $_GET['success'] : '';
    $error_message   = isset($_GET['error'])   ? $_GET['error']   : '';

} catch (Throwable $e) {
    http_response_code(500);
    echo "<h3>Server error (caught)</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Blood Requests - Staff</title>
    <link rel="icon" type="image/png" href="/LOGO.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body{background: linear-gradient(135deg,#f5f7fa 0%,#c3cfe2 100%);min-height:100vh}
        .navbar-custom{background:linear-gradient(135deg,#28a745 0%,#20c997 100%)}
        .card{border:none;border-radius:15px;box-shadow:0 4px 20px rgba(0,0,0,0.1)}
        .status-pending{background-color:#ffc107;color:#000}
        .status-approved,.status-accepted{background-color:#17a2b8;color:#fff}
        .status-fulfilled,.status-delivered{background-color:#28a745;color:#fff}
        .status-in_transit{background-color:#6f42c1;color:#fff}
        .status-rejected{background-color:#dc3545;color:#fff}
        .urgency-critical{background-color:#dc3545!important;color: white!important}
        .urgency-urgent{background-color:#ffc107!important;color: black!important}
        .urgency-normal{background-color:#6c757d!important;color:white!important}
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="/config/dashboard/staff.php"><i class="fas fa-tint me-2"></i>Blood Center - Staff</a>
            <a href="/config/dashboard/staff.php" class="btn btn-outline-light btn-sm"><i class="fas fa-arrow-left me-1"></i>Back to Dashboard</a>
        </div>
    </nav>

    <div class="container-fluid mt-4 px-4">
        <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars(urldecode($success_message)); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars(urldecode($error_message)); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Page content below... -->
        <!-- (Tables and modal are unchanged) -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filter Requests</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="pending"   <?php echo $filter_status === 'pending'   ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved"  <?php echo $filter_status === 'approved'  ? 'selected' : ''; ?>>Approved</option>
                                    <option value="fulfilled" <?php echo $filter_status === 'fulfilled' ? 'selected' : ''; ?>>Fulfilled</option>
                                    <option value="rejected"  <?php echo $filter_status === 'rejected'  ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Type</label>
                                <select class="form-select" name="type">
                                    <option value="all"      <?php echo $filter_type === 'all'      ? 'selected' : ''; ?>>All Types</option>
                                    <option value="donor"    <?php echo $filter_type === 'donor'    ? 'selected' : ''; ?>>Donor Requests</option>
                                    <option value="hospital" <?php echo $filter_type === 'hospital' ? 'selected' : ''; ?>>Hospital Requests</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2"><i class="fas fa-filter me-1"></i>Filter</button>
                                <a href="/config/dashboard/manage_blood_requests.php" class="btn btn-secondary"><i class="fas fa-times me-1"></i>Clear</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($filter_type === 'all' || $filter_type === 'donor'): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-warning d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-user me-2"></i>Donor Blood Requests</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$donor_request_exists): ?>
                            <div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>donor_blood_request table not found</div>
                        <?php elseif ($donor_requests && $donor_requests->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th><th>Donor</th><th>Contact</th><th>Blood Type</th><th>Quantity</th><th>Urgency</th><th>Reason</th><th>Status</th><th>Serial No.</th><th>Date</th><th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($r = $donor_requests->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $r['request_id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($r['donor_name'] ? $r['donor_name'] : 'N/A'); ?></strong></td>
                                        <td><small><?php echo htmlspecialchars($r['donor_contact'] ? $r['donor_contact'] : '-'); ?></small></td>
                                        <td><span class="badge bg-danger"><?php echo $r['blood_type']; ?></span></td>
                                        <td><?php echo $r['quantity']; ?>ml</td>
                                        <td><span class="badge urgency-<?php echo $r['urgency']; ?>"><?php echo ucfirst($r['urgency']); ?></span></td>
                                        <td><small><?php echo htmlspecialchars(substr($r['reason'], 0, 30)); ?>...</small></td>
                                        <td><span class="badge status-<?php echo $r['status']; ?>"><?php echo ucfirst($r['status']); ?></span></td>
                                        <td><?php echo $r['serial_number'] ? '<span class="badge bg-success">'.$r['serial_number'].'</span>' : '<span class="text-muted">-</span>'; ?></td>
                                        <td><small><?php echo date('M d, Y', strtotime($r['created_at'])); ?></small></td>
                                        <td>
                                            <?php if ($r['status'] === 'pending' || $r['status'] === 'approved'): ?>
                                            <button class="btn btn-sm btn-success" onclick="openAssignModal(<?php echo $r['request_id']; ?>, 'donor', '<?php echo $r['blood_type']; ?>', '<?php echo htmlspecialchars(addslashes($r['donor_name'] ? $r['donor_name'] : 'N/A')); ?>')">
                                                <i class="fas fa-tag"></i> Assign
                                            </button>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                            <p class="text-muted">No donor blood requests found</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($filter_type === 'all' || $filter_type === 'hospital'): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-hospital me-2"></i>Hospital Blood Requests</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$hospital_request_exists): ?>
                            <div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>hospital_blood_request table not found</div>
                        <?php elseif ($hospital_requests && $hospital_requests->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th><th>Hospital</th><th>Contact</th><th>Blood Type</th><th>Quantity</th><th>Urgency</th><th>Notes</th><th>Status</th><th>Serial No.</th><th>Date</th><th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($r = $hospital_requests->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $r['request_id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($r['hospital_name'] ? $r['hospital_name'] : 'N/A'); ?></strong></td>
                                        <td><small><?php echo htmlspecialchars($r['hospital_contact'] ? $r['hospital_contact'] : '-'); ?></small></td>
                                        <td><span class="badge bg-danger"><?php echo $r['blood_type']; ?></span></td>
                                        <td><?php echo $r['quantity_needed']; ?>ml</td>
                                        <td><span class="badge urgency-<?php echo $r['urgency']; ?>"><?php echo ucfirst($r['urgency']); ?></span></td>
                                        <td><small><?php echo htmlspecialchars(substr($r['notes'] ? $r['notes'] : '-', 0, 30)); ?></small></td>
                                        <td><span class="badge status-<?php echo $r['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $r['status'])); ?></span></td>
                                        <td><?php echo $r['serial_number'] ? '<span class="badge bg-success">'.$r['serial_number'].'</span>' : '<span class="text-muted">-</span>'; ?></td>
                                        <td><small><?php echo date('M d, Y', strtotime($r['created_at'])); ?></small></td>
                                        <td>
                                            <?php if ($r['status'] === 'pending' || $r['status'] === 'accepted'): ?>
                                            <button class="btn btn-sm btn-success" onclick="openAssignModal(<?php echo $r['request_id']; ?>, 'hospital', '<?php echo $r['blood_type']; ?>', '<?php echo htmlspecialchars(addslashes($r['hospital_name'] ? $r['hospital_name'] : 'N/A')); ?>')">
                                                <i class="fas fa-tag"></i> Assign
                                            </button>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                            <p class="text-muted">No hospital blood requests found</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="modal fade" id="assignSerialModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-tag me-2"></i>Assign Serial Number</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="assign_serial">
                        <input type="hidden" name="request_id" id="modal_request_id">
                        <input type="hidden" name="request_type" id="modal_request_type">
                        <div class="alert alert-info">
                            <strong>Requester:</strong> <span id="modal_requester_name"></span><br>
                            <strong>Blood Type:</strong> <span id="modal_blood_type" class="badge bg-danger"></span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Serial Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="serial_number" required placeholder="e.g., BLD-2026-001234">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Update Status <span class="text-danger">*</span></label>
                            <select class="form-select" name="status" required>
                                <option value="approved">Approved</option>
                                <option value="fulfilled">Fulfilled</option>
                            </select>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success"><i class="fas fa-check me-2"></i>Assign & Update</button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function openAssignModal(requestId, requestType, bloodType, requesterName) {
            document.getElementById('modal_request_id').value = requestId;
            document.getElementById('modal_request_type').value = requestType;
            document.getElementById('modal_blood_type').textContent = bloodType;
            document.getElementById('modal_requester_name').textContent = requesterName;
            var modal = new bootstrap.Modal(document.getElementById('assignSerialModal'));
            modal.show();
        }
    </script>
</body>
</html>