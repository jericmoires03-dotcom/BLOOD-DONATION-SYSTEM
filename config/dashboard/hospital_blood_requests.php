<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../../login.php");
    exit;
}
require_once '../db.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create_request') {
            $hospital_id = intval($_POST['hospital_id']);
            $blood_type = $conn->real_escape_string($_POST['blood_type']);
            $quantity_needed = intval($_POST['quantity_needed']);
            $urgency = $conn->real_escape_string($_POST['urgency']);
            $notes = $conn->real_escape_string($_POST['notes']);
            $requested_by = $_SESSION['user_id'];
            
            $stmt = $conn->prepare("INSERT INTO hospital_blood_request (hospital_id, blood_type, quantity_needed, urgency, status, requested_by, notes, created_at) VALUES (?, ?, ?, ?, 'pending', ?, ?, NOW())");
            $stmt->bind_param("isisss", $hospital_id, $blood_type, $quantity_needed, $urgency, $requested_by, $notes);
            
            if ($stmt->execute()) {
                header("Location: hospital_blood_requests.php?success=Blood request sent to hospital successfully");
            } else {
                header("Location: hospital_blood_requests.php?error=Failed to create request");
            }
            exit;
        } elseif ($_POST['action'] === 'update_status') {
            $request_id = intval($_POST['request_id']);
            $status = $conn->real_escape_string($_POST['status']);
            
            $stmt = $conn->prepare("UPDATE hospital_blood_request SET status = ?, updated_at = NOW() WHERE request_id = ?");
            $stmt->bind_param("si", $status, $request_id);
            
            if ($stmt->execute()) {
                header("Location: hospital_blood_requests. php?success=Request status updated to " . ucfirst(str_replace('_', ' ', $status)));
            } else {
                header("Location: hospital_blood_requests.php?error=Failed to update status");
            }
            exit;
        }
    }
}

// Get all hospitals for dropdown
$hospitals = $conn->query("SELECT * FROM hospital_partners WHERE status = 'active' ORDER BY hospital_name");

// Get filter
$filter_hospital = isset($_GET['hospital_id']) ? intval($_GET['hospital_id']) : 0;
$filter_status = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';

// Build query
$query = "SELECT hbr.*, hp.hospital_name, u.name as requester_name 
    FROM hospital_blood_request hbr 
    LEFT JOIN hospital_partners hp ON hbr.hospital_id = hp. hospital_id 
    LEFT JOIN users u ON hbr.requested_by = u.user_id 
    WHERE 1=1";

if ($filter_hospital > 0) {
    $query .= " AND hbr.hospital_id = " . $filter_hospital;
}
if (! empty($filter_status)) {
    $query .= " AND hbr.status = '" .  $filter_status . "'";
}
$query .= " ORDER BY FIELD(hbr.status, 'pending', 'accepted', 'in_transit', 'delivered', 'rejected'), 
    FIELD(hbr.urgency, 'critical', 'urgent', 'normal'), hbr.created_at DESC";

$requests = $conn->query($query);

$success_message = isset($_GET['success']) ? $_GET['success'] : '';
$error_message = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Blood Requests - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        .navbar-custom {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .status-pending { background-color: #ffc107; color: #000; }
        .status-accepted { background-color: #17a2b8; color: #fff; }
        .status-in_transit { background-color: #6f42c1; color: #fff; }
        .status-delivered { background-color: #28a745; color: #fff; }
        .status-rejected { background-color: #dc3545; color: #fff; }
        .urgency-critical { background-color: #dc3545 !important; color: white !important; }
        .urgency-urgent { background-color:  #ffc107 !important; color: black !important; }
        .urgency-normal { background-color: #6c757d !important; color: white !important; }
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
            <!-- Create Request Form -->
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fas fa-tint me-2"></i>Request Blood from Hospital</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="create_request">
                            <div class="mb-3">
                                <label for="hospital_id" class="form-label">Select Hospital <span class="text-danger">*</span></label>
                                <select class="form-select" id="hospital_id" name="hospital_id" required>
                                    <option value="">Choose Hospital...</option>
                                    <?php 
                                    $hospitals->data_seek(0);
                                    while ($hospital = $hospitals->fetch_assoc()): 
                                    ?>
                                    <option value="<?php echo $hospital['hospital_id']; ?>"><?php echo htmlspecialchars($hospital['hospital_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="blood_type" class="form-label">Blood Type Needed <span class="text-danger">*</span></label>
                                <select class="form-select" id="blood_type" name="blood_type" required>
                                    <option value="">Select Blood Type</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="quantity_needed" class="form-label">Quantity (ml) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="quantity_needed" name="quantity_needed" min="100" max="5000" step="50" required>
                            </div>
                            <div class="mb-3">
                                <label for="urgency" class="form-label">Urgency Level <span class="text-danger">*</span></label>
                                <select class="form-select" id="urgency" name="urgency" required>
                                    <option value="normal">Normal</option>
                                    <option value="urgent">Urgent</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Any additional notes..."></textarea>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-paper-plane me-2"></i>Send Request
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Filter -->
                <div class="card mt-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filter Requests</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET">
                            <div class="mb-3">
                                <label for="filter_hospital" class="form-label">By Hospital</label>
                                <select class="form-select" id="filter_hospital" name="hospital_id">
                                    <option value="">All Hospitals</option>
                                    <?php 
                                    $hospitals->data_seek(0);
                                    while ($hospital = $hospitals->fetch_assoc()): 
                                    ?>
                                    <option value="<?php echo $hospital['hospital_id']; ?>" <?php echo $filter_hospital == $hospital['hospital_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($hospital['hospital_name']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="filter_status" class="form-label">By Status</label>
                                <select class="form-select" id="filter_status" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="accepted" <?php echo $filter_status === 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                    <option value="in_transit" <?php echo $filter_status === 'in_transit' ? 'selected' : ''; ?>>In Transit</option>
                                    <option value="delivered" <?php echo $filter_status === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                    <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-secondary">
                                    <i class="fas fa-filter me-2"></i>Apply Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Requests List -->
            <div class="col-md-8 mb-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Blood Requests</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($requests && $requests->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Hospital</th>
                                        <th>Blood Type</th>
                                        <th>Quantity</th>
                                        <th>Urgency</th>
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
                                        <td><?php echo htmlspecialchars($request['hospital_name'] ? $request['hospital_name'] : 'N/A'); ?></td>
                                        <td><span class="badge bg-danger"><?php echo $request['blood_type']; ?></span></td>
                                        <td><?php echo $request['quantity_needed']; ?>ml</td>
                                        <td><span class="badge urgency-<?php echo $request['urgency']; ?>"><?php echo ucfirst($request['urgency']); ?></span></td>
                                        <td><span class="badge status-<?php echo $request['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?></span></td>
                                        <td>
                                            <?php if ($request['serial_number']): ?>
                                            <span class="badge bg-success"><?php echo $request['serial_number']; ?></span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($request['created_at'])); ?></td>
                                        <td>
                                            <?php if ($request['status'] === 'pending'): ?>
                                            <form method="POST" style="display:  inline;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                                <input type="hidden" name="status" value="rejected">
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Reject this request?')">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                            <?php elseif ($request['status'] === 'in_transit'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                                <input type="hidden" name="status" value="delivered">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="fas fa-check me-1"></i>Delivered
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
                            <i class="fas fa-tint fa-4x text-muted mb-3"></i>
                            <h5>No Blood Requests</h5>
                            <p class="text-muted">Create a request to coordinate with hospital partners</p>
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