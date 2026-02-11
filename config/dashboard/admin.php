<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location:  ../../login.php");
    exit;
}
require_once '../db.php';

$show_loading = isset($_SESSION['login_success']);
if ($show_loading) {
    unset($_SESSION['login_success']);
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

function tableExists($conn, $tableName) {
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result && $result->num_rows > 0;
}

$total_users = safeCount($conn, "SELECT COUNT(*) as count FROM users");
$total_donors = safeCount($conn, "SELECT COUNT(*) as count FROM donors");
$total_seekers = safeCount($conn, "SELECT COUNT(*) as count FROM seekers");
$total_staff = safeCount($conn, "SELECT COUNT(*) as count FROM staff");
$total_blood_units = safeCount($conn, "SELECT COUNT(*) as count FROM blood_units");
$available_units = safeCount($conn, "SELECT COUNT(*) as count FROM blood_units WHERE available_status = 1");

$total_hospitals = 0;
$pending_hospital_requests = 0;
$unread_messages = 0;
$pending_donor_requests = 0;

if (tableExists($conn, 'hospital_partners')) {
    $total_hospitals = safeCount($conn, "SELECT COUNT(*) as count FROM hospital_partners WHERE status = 'active'");
}
if (tableExists($conn, 'hospital_blood_request')) {
    $pending_hospital_requests = safeCount($conn, "SELECT COUNT(*) as count FROM hospital_blood_request WHERE status = 'pending'");
}
if (tableExists($conn, 'hospital_messages')) {
    $unread_messages = safeCount($conn, "SELECT COUNT(*) as count FROM hospital_messages WHERE is_read = 0");
}
if (tableExists($conn, 'donor_blood_request')) {
    $pending_donor_requests = safeCount($conn, "SELECT COUNT(*) as count FROM donor_blood_request WHERE status = 'pending'");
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

$recent_hospital_requests = null;
if (tableExists($conn, 'hospital_blood_request') && tableExists($conn, 'hospital_partners')) {
    try {
        $recent_hospital_requests = $conn->query("SELECT hbr.*, hp.hospital_name FROM hospital_blood_request hbr LEFT JOIN hospital_partners hp ON hbr.hospital_id = hp.hospital_id ORDER BY hbr.created_at DESC LIMIT 5");
    } catch (Exception $e) {
        $recent_hospital_requests = null;
    }
}

$recent_messages = null;
if (tableExists($conn, 'hospital_messages') && tableExists($conn, 'hospital_partners')) {
    try {
        $recent_messages = $conn->query("SELECT hm.*, hp.hospital_name FROM hospital_messages hm LEFT JOIN hospital_partners hp ON hm.hospital_id = hp.hospital_id ORDER BY hm.created_at DESC LIMIT 5");
    } catch (Exception $e) {
        $recent_messages = null;
    }
}

$success_message = isset($_GET['success']) ? $_GET['success'] : '';
$error_message = isset($_GET['error']) ? $_GET['error'] : '';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Kidapawan City Blood Center</title>
    <link rel="icon" type="image/png" href="../../LOGO.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background:  transparent;
            min-height: 100vh;
        }
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width:  100%;
            height: 100%;
            background: url('../../LOGO.png') no-repeat center center;
            background-size: cover;
            opacity: 0.9;
            z-index: -1;
        }
        .sidebar {
            background: linear-gradient(135deg, rgba(220, 38, 38, 0.95) 0%, rgba(153, 27, 27, 0.95) 100%);
            min-height: 100vh;
        }
        .admin-profile {
            text-align: center;
            padding: 24px 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 20px;
        }
        .admin-profile img {
            width: 80px;
            height: 80px;
            border-radius:  50%;
            border: 3px solid rgba(255, 255, 255, 0.3);
            object-fit: cover;
            margin-bottom: 12px;
        }
        .brand-name {
            color: white;
            font-size: 1.1rem;
            font-weight:  600;
            margin-bottom:  4px;
        }
        .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            padding: 12px 20px;
            margin:  4px 12px;
            border-radius:  12px;
            transition: all 0.3s ease;
            font-weight: 500;
            position: relative;
        }
        .nav-link:hover, .nav-link.active {
            background: rgba(255, 255, 255, 0.15);
            color: white ! important;
        }
        .nav-link i {
            width: 20px;
            margin-right: 8px;
        }
        .stat-card {
            border-left: 4px solid;
            transition: transform 0.2s;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .page-header {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 24px;
            margin-bottom:  24px;
            border-left: 4px solid #dc2626;
        }
        .page-title {
            font-size: 1.75rem;
            font-weight:  700;
            color: #1e293b;
            margin:  0;
        }
        .card {
            background: rgba(255, 255, 255, 0.95);
            border:  none;
            border-radius: 15px;
        }
        .logout-btn {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            border: none;
            margin:  20px 12px 12px 12px;
            border-radius: 12px;
            padding: 12px 20px;
        }
        .login-loader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10000;
        }
        .loader-content {
            text-align: center;
            color: white;
        }
        .logo-spinner {
            width: 80px;
            height: 80px;
            border-radius:  50%;
            animation: spin 2s linear infinite;
            margin: 0 auto 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }
        @keyframes spin {
            0% { transform: rotateY(0deg); }
            100% { transform: rotateY(360deg); }
        }
        .blood-type-card {
            text-align: center;
            padding: 15px;
            border-radius: 10px;
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            margin-bottom: 10px;
        }
        .blood-type-card h4 {
            color: #dc2626;
            margin: 0;
            font-weight: bold;
        }
        .notification-badge {
            position: absolute;
            top: 5px;
            right: 15px;
            font-size: 0.7rem;
        }
        .status-pending { background-color: #ffc107; color: #000; }
        .status-accepted { background-color: #17a2b8; color: #fff; }
        .status-in_transit { background-color: #6f42c1; color: #fff; }
        .status-delivered { background-color: #28a745; color: #fff; }
        .status-rejected { background-color: #dc3545; color: #fff; }
    </style>
</head>
<body>
    <?php if ($show_loading): ?>
    <div class="login-loader" id="loginLoader">
        <div class="loader-content">
            <img src="../../LOGO.png" alt="Loading" class="logo-spinner">
            <h4>Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h4>
            <p>Loading Admin Dashboard...</p>
        </div>
    </div>
    <?php endif; ?>

    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="admin-profile">
                        <img src="../../LOGO.png" alt="Kidapawan City Blood Center Logo">
                        <div class="brand-name">Kidapawan City Blood Center</div>
                        <h5 class="text-white mb-1">Admin Panel</h5>
                        <small class="text-white-50"><?php echo htmlspecialchars($admin_name); ?></small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="admin.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_users.php">
                                <i class="fas fa-users"></i> Manage Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="inventory.php">
                                <i class="fas fa-flask"></i> Blood Inventory
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="match_requests.php">
                                <i class="fas fa-handshake"></i> Match Requests
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="view_appointments.php">
                                <i class="fas fa-calendar-check"></i> View Appointments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="hospital_partners.php">
                                <i class="fas fa-hospital"></i> Hospital Partners
                                <?php if ($total_hospitals > 0): ?>
                                <span class="badge bg-success notification-badge"><?php echo $total_hospitals; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="hospital_messages.php">
                                <i class="fas fa-envelope"></i> Hospital Messages
                                <?php if ($unread_messages > 0): ?>
                                <span class="badge bg-warning notification-badge"><?php echo $unread_messages; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="hospital_blood_requests.php">
                                <i class="fas fa-tint"></i> Hospital Blood Requests
                                <?php if ($pending_hospital_requests > 0): ?>
                                <span class="badge bg-danger notification-badge"><?php echo $pending_hospital_requests; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donor_blood_requests.php">
                                <i class="fas fa-hand-holding-heart"></i> Donor Blood Requests
                                <?php if ($pending_donor_requests > 0): ?>
                                <span class="badge bg-warning notification-badge"><?php echo $pending_donor_requests; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <!-- Reports moved after Donor Blood Requests -->
                        <li class="nav-item">
                            <a class="nav-link" href="admin_reports.php">
                                <i class="fas fa-chart-bar"></i> Reports
                            </a>
                        </li>
                    </ul>

                    <a class="nav-link logout-btn text-white" href="../../logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="page-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="page-title mb-0">
                                <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
                            </h1>
                            <small class="text-muted">Kidapawan City Blood Center - Real-time Overview</small>
                        </div>
                        <!-- System Online badge removed -->
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card border-primary">
                            <div class="card-body text-center">
                                <i class="fas fa-users fa-2x text-primary mb-2"></i>
                                <h3 class="text-primary"><?php echo $total_users; ?></h3>
                                <p class="text-muted mb-0">Total Users</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card border-success">
                            <div class="card-body text-center">
                                <i class="fas fa-hand-holding-heart fa-2x text-success mb-2"></i>
                                <h3 class="text-success"><?php echo $total_donors; ?></h3>
                                <p class="text-muted mb-0">Donors</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card border-info">
                            <div class="card-body text-center">
                                <i class="fas fa-search fa-2x text-info mb-2"></i>
                                <h3 class="text-info"><?php echo $total_seekers; ?></h3>
                                <p class="text-muted mb-0">Blood Seekers</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card border-warning">
                            <div class="card-body text-center">
                                <i class="fas fa-user-md fa-2x text-warning mb-2"></i>
                                <h3 class="text-warning"><?php echo $total_staff; ?></h3>
                                <p class="text-muted mb-0">Staff Members</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <div class="card stat-card border-danger">
                            <div class="card-body text-center">
                                <i class="fas fa-flask fa-2x text-danger mb-2"></i>
                                <h3 class="text-danger"><?php echo $total_blood_units; ?></h3>
                                <p class="text-muted mb-0">Total Blood Units</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card stat-card border-success">
                            <div class="card-body text-center">
                                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                <h3 class="text-success"><?php echo $available_units; ?></h3>
                                <p class="text-muted mb-0">Available Units</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Removed Blood Inventory by Type, Recent Hospital Requests, Recent Messages, Quick Actions -->

                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-hospital me-2"></i>Hospital Communications & Coordination</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 text-center mb-3">
                                        <div class="p-3 bg-light rounded">
                                            <i class="fas fa-hospital fa-3x text-primary mb-2"></i>
                                            <h4 class="text-primary"><?php echo $total_hospitals; ?></h4>
                                            <p class="mb-2">Active Hospital Partners</p>
                                            <a href="hospital_partners.php" class="btn btn-primary btn-sm">Manage Partners</a>
                                        </div>
                                    </div>
                                    <div class="col-md-3 text-center mb-3">
                                        <div class="p-3 bg-light rounded">
                                            <i class="fas fa-envelope fa-3x text-info mb-2"></i>
                                            <h4 class="text-info"><?php echo $unread_messages; ?></h4>
                                            <p class="mb-2">Unread Messages</p>
                                            <a href="hospital_messages.php" class="btn btn-info btn-sm">View Messages</a>
                                        </div>
                                    </div>
                                    <div class="col-md-3 text-center mb-3">
                                        <div class="p-3 bg-light rounded">
                                            <i class="fas fa-tint fa-3x text-danger mb-2"></i>
                                            <h4 class="text-danger"><?php echo $pending_hospital_requests; ?></h4>
                                            <p class="mb-2">Hospital Requests</p>
                                            <a href="hospital_blood_requests.php" class="btn btn-danger btn-sm">Process Requests</a>
                                        </div>
                                    </div>
                                    <div class="col-md-3 text-center mb-3">
                                        <div class="p-3 bg-light rounded">
                                            <i class="fas fa-hand-holding-heart fa-3x text-warning mb-2"></i>
                                            <h4 class="text-warning"><?php echo $pending_donor_requests; ?></h4>
                                            <p class="mb-2">Donor Requests</p>
                                            <a href="donor_blood_requests.php" class="btn btn-warning btn-sm">Process Requests</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        <?php if ($show_loading): ?>
        setTimeout(function() {
            var loader = document.getElementById('loginLoader');
            if (loader) {
                loader.style.display = 'none';
            }
        }, 2000);
        <?php endif; ?>
    </script>
</body>
</html>