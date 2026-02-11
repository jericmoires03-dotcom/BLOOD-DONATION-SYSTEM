<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Staff') {
    header("Location: ../../login.php");
    exit;
}
require_once '../db.php';

$show_loading = isset($_SESSION['login_success']);
if ($show_loading) {
    unset($_SESSION['login_success']);
}

function tableExists($conn, $tableName) {
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return ($result && $result->num_rows > 0);
}

function safeCount($conn, $query) {
    try {
        $result = $conn->query($query);
        if ($result) {
            return $result->fetch_assoc()['count'];
        }
        return 0;
    } catch (Exception $e) {
        return 0;
    }
}

$staff = array('name' => 'Staff', 'department' => 'General');
try {
    $staff_query = $conn->prepare("SELECT staff.*, users.name, users.email, users.contact_no FROM staff JOIN users ON staff.user_id = users.user_id WHERE users.user_id = ?");
    if ($staff_query) {
        $staff_query->bind_param("i", $_SESSION['user_id']);
        $staff_query->execute();
        $result = $staff_query->get_result();
        if ($result && $result->num_rows > 0) {
            $staff = $result->fetch_assoc();
        }
    }
} catch (Exception $e) {
    $staff = array('name' => isset($_SESSION['name']) ? $_SESSION['name'] :  'Staff', 'department' => 'General');
}

$total_blood_units = safeCount($conn, "SELECT COUNT(*) as count FROM blood_units");
$available_units = safeCount($conn, "SELECT COUNT(*) as count FROM blood_units WHERE available_status = 1");

$donor_request_exists = tableExists($conn, 'donor_blood_request');
$hospital_request_exists = tableExists($conn, 'hospital_blood_request');
$hospital_partners_exists = tableExists($conn, 'hospital_partners');

$pending_donor_requests = 0;
$pending_hospital_requests = 0;

if ($donor_request_exists) {
    $pending_donor_requests = safeCount($conn, "SELECT COUNT(*) as count FROM donor_blood_request WHERE status = 'pending'");
}

if ($hospital_request_exists) {
    $pending_hospital_requests = safeCount($conn, "SELECT COUNT(*) as count FROM hospital_blood_request WHERE status = 'pending'");
}

$recent_units = null;
try {
    $recent_units = $conn->query("SELECT blood_units.*, users.name as donor_name FROM blood_units LEFT JOIN donors ON blood_units.donor_id = donors.donor_id LEFT JOIN users ON donors.user_id = users.user_id ORDER BY blood_units.unit_id DESC LIMIT 5");
} catch (Exception $e) {
    $recent_units = null;
}

$donor_requests = null;
if ($donor_request_exists) {
    try {
        $donor_requests = $conn->query("SELECT donor_blood_request.*, users. name as donor_name FROM donor_blood_request LEFT JOIN donors ON donor_blood_request.donor_id = donors.donor_id LEFT JOIN users ON donors.user_id = users.user_id WHERE donor_blood_request.status = 'pending' ORDER BY FIELD(donor_blood_request.urgency, 'critical', 'urgent', 'normal'), donor_blood_request.created_at DESC LIMIT 10");
    } catch (Exception $e) {
        $donor_requests = null;
    }
}

$hospital_requests = null;
if ($hospital_request_exists && $hospital_partners_exists) {
    try {
        $hospital_requests = $conn->query("SELECT hospital_blood_request.*, hospital_partners.hospital_name FROM hospital_blood_request LEFT JOIN hospital_partners ON hospital_blood_request.hospital_id = hospital_partners.hospital_id WHERE hospital_blood_request.status = 'pending' ORDER BY FIELD(hospital_blood_request.urgency, 'critical', 'urgent', 'normal'), hospital_blood_request.created_at DESC LIMIT 10");
    } catch (Exception $e) {
        $hospital_requests = null;
    }
}

$inventory_data = array();
try {
    $blood_inventory = $conn->query("SELECT blood_type, COUNT(*) as count FROM blood_units WHERE available_status = 1 GROUP BY blood_type ORDER BY blood_type");
    if ($blood_inventory) {
        while ($row = $blood_inventory->fetch_assoc()) {
            $inventory_data[$row['blood_type']] = $row['count'];
        }
    }
} catch (Exception $e) {
    $inventory_data = array();
}

$success_message = isset($_GET['success']) ? $_GET['success'] : '';
$error_message = isset($_GET['error']) ? $_GET['error'] : '';
$staff_name = isset($staff['name']) ? $staff['name'] : 'Staff';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - Kidapawan Blood Center</title>
    <link rel="icon" type="image/png" href="../../LOGO.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body{background: url('../../LOGO.png') no-repeat center center;background-size:cover;background-attachment:fixed;min-height:100vh}
        body::before{content:'';position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(255,255,255,0.1);z-index:-1}
        .sidebar{background: linear-gradient(135deg,rgba(40,167,69,0.95),rgba(32,201,151,0.95));min-height:100vh}
        .nav-link:hover{background-color:rgba(255,255,255,0.1);border-radius:5px}
        .stat-card{border-left:4px solid;transition:transform 0.2s;background:rgba(255,255,255,0.95)}
        .stat-card:hover{transform:translateY(-2px)}
        .welcome-card{background:linear-gradient(135deg,rgba(40,167,69,0.9),rgba(32,201,151,0.9));color:white}
        .card{background:rgba(255,255,255,0.95);border:none;border-radius:15px}
        .login-loader{position:fixed;top:0;left:0;width:100%;height:100%;background:linear-gradient(135deg,#28a745 0%,#20c997 100%);display:flex;justify-content:center;align-items:center;z-index:10000}
        .loader-content{text-align:center;color:white}
        .logo-spinner{width:80px;height:80px;border-radius:50%;animation:spin 2s linear infinite;margin:0 auto 20px;border:3px solid rgba(255,255,255,0.3)}
        @keyframes spin{0%{transform:rotateY(0deg)}100%{transform:rotateY(360deg)}}
        .urgency-critical{background-color:#dc3545! important;color:white! important}
        .urgency-urgent{background-color:#ffc107!important;color:black!important}
        .urgency-normal{background-color:#6c757d!important;color: white!important}
        .blood-type-card{text-align:center;padding:10px;border-radius:10px;background:linear-gradient(135deg,#fee2e2,#fecaca);margin-bottom:10px}
        .blood-type-card h5{color:#dc2626;margin:0;font-weight:bold}
        .notification-badge{position:absolute;top:5px;right:15px;font-size:0.7rem}
    </style>
</head>
<body>
    <?php if ($show_loading): ?>
    <div class="login-loader" id="loginLoader">
        <div class="loader-content">
            <img src="../../LOGO.png" alt="Loading" class="logo-spinner">
            <h4>Welcome, <?php echo htmlspecialchars($staff_name); ?>!</h4>
            <p>Loading Staff Dashboard...</p>
        </div>
    </div>
    <?php endif; ?>

    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <img src="../../LOGO.png" alt="Blood Center Logo" style="width: 80px;height:80px;border-radius:50%;border:3px solid rgba(255,255,255,0.3);object-fit:cover;margin-bottom:12px;">
                        <h5 class="text-white">Staff Panel</h5>
                        <small class="text-white-50"><?php echo htmlspecialchars($staff_name); ?></small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link text-white active" href="staff.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="inventory.php">
                                <i class="fas fa-flask me-2"></i>Blood Inventory
                            </a>
                        </li>
                        <li class="nav-item" style="position:relative;">
                            <a class="nav-link text-white" href="manage_blood_requests.php">
                                <i class="fas fa-tasks me-2"></i>Blood Requests
                                <?php $total_pending = $pending_donor_requests + $pending_hospital_requests; ?>
                                <?php if ($total_pending > 0): ?>
                                <span class="badge bg-danger notification-badge"><?php echo $total_pending; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="match_requests.php">
                                <i class="fas fa-handshake me-2"></i>Match Requests
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="donated_blood.php">
                                <i class="fas fa-tint me-2"></i>Donated Blood
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="process_request.php">
                                <i class="fas fa-cogs me-2"></i>Process
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-white bg-danger rounded" href="../../logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show mt-3">
                    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show mt-3">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="welcome-card rounded p-4 mb-4 mt-3">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2><i class="fas fa-user-md me-2"></i>Welcome, <?php echo htmlspecialchars($staff_name); ?>!</h2>
                            <p class="mb-0">Department: <?php echo isset($staff['department']) ? htmlspecialchars($staff['department']) : 'General'; ?></p>
                            <small>Manage blood inventory, process requests, and assign serial numbers</small>
                        </div>
                        <div class="col-md-4 text-end">
                            <i class="fas fa-hospital fa-4x opacity-50"></i>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card border-primary">
                            <div class="card-body text-center">
                                <i class="fas fa-flask fa-2x text-primary mb-2"></i>
                                <h3 class="text-primary"><?php echo $total_blood_units; ?></h3>
                                <p class="text-muted mb-0">Total Blood Units</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card border-success">
                            <div class="card-body text-center">
                                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                <h3 class="text-success"><?php echo $available_units; ?></h3>
                                <p class="text-muted mb-0">Available Units</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card border-warning">
                            <div class="card-body text-center">
                                <i class="fas fa-user-clock fa-2x text-warning mb-2"></i>
                                <h3 class="text-warning"><?php echo $pending_donor_requests; ?></h3>
                                <p class="text-muted mb-0">Donor Requests</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card border-info">
                            <div class="card-body text-center">
                                <i class="fas fa-hospital fa-2x text-info mb-2"></i>
                                <h3 class="text-info"><?php echo $pending_hospital_requests; ?></h3>
                                <p class="text-muted mb-0">Hospital Requests</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- "Blood Inventory by Type" section already removed earlier -->

                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-tag me-2"></i>Assign Serial Numbers to Blood Requests</h5>
                                <a href="manage_blood_requests.php" class="btn btn-light btn-sm">View All</a>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="border-bottom pb-2 text-primary">
                                            <i class="fas fa-user me-2"></i>Donor Blood Requests
                                            <span class="badge bg-warning float-end"><?php echo $pending_donor_requests; ?> Pending</span>
                                        </h6>
                                        <?php if (! $donor_request_exists): ?>
                                            <div class="alert alert-warning">
                                                <small><i class="fas fa-exclamation-triangle me-1"></i>donor_blood_request table not found</small>
                                            </div>
                                        <?php elseif ($donor_requests && $donor_requests->num_rows > 0): ?>
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover">
                                                    <thead class="table-light">
                                                        <tr><th>ID</th><th>Donor</th><th>Type</th><th>Qty</th><th>Urgency</th><th>Action</th></tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php while ($request = $donor_requests->fetch_assoc()): ?>
                                                        <tr>
                                                            <td>#<?php echo $request['request_id']; ?></td>
                                                            <td><?php echo htmlspecialchars($request['donor_name'] ?  $request['donor_name'] :  'N/A'); ?></td>
                                                            <td><span class="badge bg-danger"><?php echo $request['blood_type']; ?></span></td>
                                                            <td><?php echo $request['quantity']; ?>ml</td>
                                                            <td><span class="badge urgency-<?php echo $request['urgency']; ?>"><?php echo ucfirst($request['urgency']); ?></span></td>
                                                            <td>
                                                                <button class="btn btn-sm btn-success" onclick="openAssignModal(<?php echo $request['request_id']; ?>, 'donor', '<?php echo $request['blood_type']; ?>', '<?php echo htmlspecialchars(addslashes($request['donor_name'] ? $request['donor_name'] : 'N/A')); ?>')">
                                                                    <i class="fas fa-tag"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                        <?php endwhile; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-center py-4">
                                                <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                                                <p class="text-muted mb-0">No pending donor requests</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <h6 class="border-bottom pb-2 text-info">
                                            <i class="fas fa-hospital me-2"></i>Hospital Blood Requests
                                            <span class="badge bg-danger float-end"><?php echo $pending_hospital_requests; ?> Pending</span>
                                        </h6>
                                        <?php if (!$hospital_request_exists): ?>
                                            <div class="alert alert-warning">
                                                <small><i class="fas fa-exclamation-triangle me-1"></i>hospital_blood_request table not found</small>
                                            </div>
                                        <?php elseif ($hospital_requests && $hospital_requests->num_rows > 0): ?>
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover">
                                                    <thead class="table-light">
                                                        <tr><th>ID</th><th>Hospital</th><th>Type</th><th>Qty</th><th>Urgency</th><th>Action</th></tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php while ($request = $hospital_requests->fetch_assoc()): ?>
                                                        <tr>
                                                            <td>#<?php echo $request['request_id']; ?></td>
                                                            <td><?php echo htmlspecialchars($request['hospital_name'] ? $request['hospital_name'] : 'N/A'); ?></td>
                                                            <td><span class="badge bg-danger"><?php echo $request['blood_type']; ?></span></td>
                                                            <td><?php echo $request['quantity_needed']; ?>ml</td>
                                                            <td><span class="badge urgency-<?php echo $request['urgency']; ?>"><?php echo ucfirst($request['urgency']); ?></span></td>
                                                            <td>
                                                                <button class="btn btn-sm btn-success" onclick="openAssignModal(<?php echo $request['request_id']; ?>, 'hospital', '<?php echo $request['blood_type']; ?>', '<?php echo htmlspecialchars(addslashes($request['hospital_name'] ? $request['hospital_name'] : 'N/A')); ?>')">
                                                                    <i class="fas fa-tag"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                        <?php endwhile; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-center py-4">
                                                <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                                                <p class="text-muted mb-0">No pending hospital requests</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-history me-2"></i>Recent Blood Units</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($recent_units && $recent_units->num_rows > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                            <thead><tr><th>Unit ID</th><th>Blood Type</th><th>Donor</th><th>Status</th></tr></thead>
                                            <tbody>
                                                <?php while ($unit = $recent_units->fetch_assoc()): ?>
                                                <tr>
                                                    <td>#<?php echo $unit['unit_id']; ?></td>
                                                    <td><span class="badge bg-danger"><?php echo $unit['blood_type']; ?></span></td>
                                                    <td><?php echo htmlspecialchars($unit['donor_name'] ? $unit['donor_name'] : 'N/A'); ?></td>
                                                    <td>
                                                        <?php if ($unit['available_status']): ?>
                                                            <span class="badge bg-success">Available</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Used</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="text-center mt-2">
                                        <a href="inventory.php" class="btn btn-sm btn-outline-primary">View All Units</a>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>No blood units recorded yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Removed Tasks Overview card -->

                </div>
            </main>
        </div>
    </div>

    <div class="modal fade" id="assignSerialModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-tag me-2"></i>Assign Serial Number</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="assignSerialForm" method="POST" action="process_assign_serial.php">
                        <input type="hidden" name="request_id" id="modal_request_id">
                        <input type="hidden" name="request_type" id="modal_request_type">
                        <input type="hidden" name="processed_by" value="<?php echo $_SESSION['user_id']; ?>">
                        <div class="alert alert-info">
                            <strong>Requester:</strong> <span id="modal_requester_name"></span><br>
                            <strong>Blood Type Needed:</strong> <span id="modal_blood_type" class="badge bg-danger"></span>
                        </div>
                        <div class="mb-3">
                            <label for="serial_number" class="form-label">Serial Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="serial_number" name="serial_number" required placeholder="e.g., BLD-2026-001234">
                            <small class="text-muted">Enter the blood unit serial number</small>
                        </div>
                        <div class="mb-3">
                            <label for="modal_status" class="form-label">Update Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="modal_status" name="status" required>
                                <option value="approved">Approved</option>
                                <option value="fulfilled">Fulfilled</option>
                            </select>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success"><i class="fas fa-check me-2"></i>Assign Serial & Update</button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        <?php if ($show_loading): ?>
        setTimeout(function(){var loader=document.getElementById('loginLoader');if(loader){loader.style.display='none';}},2000);
        <?php endif; ?>

        function openAssignModal(requestId,requestType,bloodType,requesterName){
            document.getElementById('modal_request_id').value=requestId;
            document.getElementById('modal_request_type').value=requestType;
            document.getElementById('modal_blood_type').textContent=bloodType;
            document.getElementById('modal_requester_name').textContent=requesterName;
            var modal=new bootstrap.Modal(document.getElementById('assignSerialModal'));
            modal.show();
        }

        setTimeout(function(){var alerts=document.querySelectorAll('. alert-dismissible');alerts.forEach(function(alert){var bsAlert=new bootstrap.Alert(alert);bsAlert.close();});},5000);
    </script>
</body>
</html>