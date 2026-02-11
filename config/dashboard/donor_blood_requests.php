<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location:  ../../login.php");
    exit;
}
require_once '../db.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_status') {
            $request_id = intval($_POST['request_id']);
            $status = $conn->real_escape_string($_POST['status']);
            
            $stmt = $conn->prepare("UPDATE donor_blood_request SET status = ?, processed_by = ?, updated_at = NOW() WHERE request_id = ?");
            $stmt->bind_param("sii", $status, $_SESSION['user_id'], $request_id);
            
            if ($stmt->execute()) {
                header("Location: donor_blood_requests.php?success=Request status updated");
            } else {
                header("Location: donor_blood_requests.php?error=Failed to update status");
            }
            exit;
        }
    }
}

// Get filter
$filter_status = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';

// Build query
$query = "SELECT dbr.*, u.name as donor_name, u.email as donor_email, u.contact_no as donor_contact, p.name as processed_by_name
    FROM donor_blood_request dbr 
    LEFT JOIN donors d ON dbr.donor_id = d.donor_id 
    LEFT JOIN users u ON d.user_id = u.user_id 
    LEFT JOIN users p ON dbr.processed_by = p.user_id
    WHERE 1=1";

if (! empty($filter_status)) {
    $query .= " AND dbr.status = '" . $filter_status . "'";
}
$query .= " ORDER BY FIELD(dbr.status, 'pending', 'approved', 'fulfilled', 'rejected'), 
    FIELD(dbr. urgency, 'critical', 'urgent', 'normal'), dbr.created_at DESC";

$requests = $conn->query($query);

$success_message = isset($_GET['success']) ? $_GET['success'] :  '';
$error_message = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donor Blood Requests - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        .navbar-custom {
            background:  linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .status-pending { background-color: #ffc107; color: #000; }
        .status-approved { background-color: #17a2b8; color: #fff; }
        .status-fulfilled { background-color: #28a745; color: #fff; }
        .status-rejected { background-color: #dc3545; color: #fff; }
        .urgency-critical { background-color: #dc3545 ! important; color: white !important; }
        .urgency-urgent { background-color: #ffc107 !important; color: black !important; }
        .urgency-normal { background-color:  #6c757d !important; color: white !important; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="admin.php">
                <i class="fas fa-tint me-2"></i>Blood Center - Admin
            </a>
            <div class="d-flex align-items-center">
                <a href="admin.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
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

        <div class="row">
            <!-- Filter -->
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filter Requests</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET">
                            <div class="mb-3">
                                <label for="filter_status" class="form-label">By Status</label>
                                <select class="form-select" id="filter_status" name="status" onchange="this.form.submit()">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo $filter_status === 'pending' ?  'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="fulfilled" <?php echo $filter_status === 'fulfilled' ? 'selected' : ''; ?>>Fulfilled</option>
                                    <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Stats -->
                <div class="card mt-4">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Quick Stats</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $pending_count = $conn->query("SELECT COUNT(*) as count FROM donor_blood_request WHERE status = 'pending'")->fetch_assoc()['count'];
                        $approved_count = $conn->query("SELECT COUNT(*) as count FROM donor_blood_request WHERE status = 'approved'")->fetch_assoc()['count'];
                        $fulfilled_count = $conn->query("SELECT COUNT(*) as count FROM donor_blood_request WHERE status = 'fulfilled'")->fetch_assoc()['count'];
                        ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Pending: </span>
                            <span class="badge bg-warning"><?php echo $pending_count; ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Approved:</span>
                            <span class="badge bg-info"><?php echo $approved_count; ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Fulfilled:</span>
                            <span class="badge bg-success"><?php echo $fulfilled_count; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Requests List -->
            <div class="col-md-9 mb-4">
                <div class="card">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0"><i class="fas fa-hand-holding-heart me-2"></i>Donor Blood Requests</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($requests && $requests->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Donor</th>
                                        <th>Contact</th>
                                        <th>Blood Type</th>
                                        <th>Quantity</th>
                                        <th>Urgency</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Serial No.</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($request = $requests->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $request['request_id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($request['donor_name'] ? $request['donor_name'] : 'N/A'); ?></strong></td>
                                        <td>
                                            <small>
                                                <?php echo htmlspecialchars($request['donor_email'] ? $request['donor_email'] : '-'); ?><br>
                                                <?php echo htmlspecialchars($request['donor_contact'] ? $request['donor_contact'] : '-'); ?>
                                            </small>
                                        </td>
                                        <td><span class="badge bg-danger"><?php echo $request['blood_type']; ?></span></td>
                                        <td><?php echo $request['quantity']; ?>ml</td>
                                        <td><span class="badge urgency-<?php echo $request['urgency']; ?>"><?php echo ucfirst($request['urgency']); ?></span></td>
                                        <td><small><?php echo htmlspecialchars(substr($request['reason'], 0, 30)); ?>...</small></td>
                                        <td><span class="badge status-<?php echo $request['status']; ?>"><?php echo ucfirst($request['status']); ?></span></td>
                                        <td>
                                            <?php if ($request['serial_number']): ?>
                                            <span class="badge bg-success"><?php echo $request['serial_number']; ?></span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><small><?php echo date('M d, Y', strtotime($request['created_at'])); ?></small></td>
                                        <td>
                                            <?php if ($request['status'] === 'pending'): ?>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                                    <input type="hidden" name="status" value="approved">
                                                    <button type="submit" class="btn btn-success btn-sm" title="Approve">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                                    <input type="hidden" name="status" value="rejected">
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Reject" onclick="return confirm('Reject this request?')">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </form>
                                            </div>
                                            <?php elseif ($request['status'] === 'approved'): ?>
                                            <form method="POST" style="display:  inline;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                                <input type="hidden" name="status" value="fulfilled">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-check-double me-1"></i>Fulfill
                                                </button>
                                            </form>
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
                        <div class="text-center py-5">
                            <i class="fas fa-hand-holding-heart fa-4x text-muted mb-3"></i>
                            <h5>No Donor Blood Requests</h5>
                            <p class="text-muted">Donor requests will appear here when submitted</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>