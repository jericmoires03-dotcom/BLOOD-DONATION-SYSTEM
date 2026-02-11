<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Donor') {
    header("Location: ../../login. php");
    exit;
}
require_once '../db.php';

$user_id = $_SESSION['user_id'];

// Get donor info
$donor_query = $conn->prepare("SELECT d.*, u.name FROM donors d JOIN users u ON d. user_id = u.user_id WHERE u.user_id = ?");
$donor_query->bind_param("i", $user_id);
$donor_query->execute();
$donor = $donor_query->get_result()->fetch_assoc();

// Get all blood requests for this donor
$requests_query = $conn->prepare("SELECT * FROM donor_blood_request WHERE donor_id = ? ORDER BY created_at DESC");
$requests_query->bind_param("i", $donor['donor_id']);
$requests_query->execute();
$requests = $requests_query->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Blood Requests - Blood Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #dc2626, #991b1b);
            color:  white;
            padding: 1. 5rem 0;
        }
        .status-pending { background-color: #ffc107; color: #000; }
        .status-approved { background-color: #17a2b8; color: #fff; }
        .status-fulfilled { background-color: #28a745; color: #fff; }
        .status-rejected { background-color: #dc3545; color: #fff; }
    </style>
</head>
<body>
    <div class="hero-section">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="fas fa-tint me-2"></i>My Blood Requests</h2>
                    <p class="mb-0">Track your blood requests and serial numbers</p>
                </div>
                <a href="donor.php" class="btn btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>All Blood Requests</h5>
            </div>
            <div class="card-body">
                <?php if ($requests->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>Blood Type</th>
                                    <th>Quantity</th>
                                    <th>Urgency</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th>Serial Number</th>
                                    <th>Date Requested</th>
                                    <th>Last Updated</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($request = $requests->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= $request['request_id'] ?></td>
                                    <td><span class="badge bg-danger"><?= $request['blood_type'] ?></span></td>
                                    <td><?= $request['quantity'] ?> ml</td>
                                    <td>
                                        <span class="badge bg-<?= $request['urgency'] == 'critical' ? 'danger' : ($request['urgency'] == 'urgent' ?  'warning' : 'secondary') ?>">
                                            <?= ucfirst($request['urgency']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars(substr($request['reason'], 0, 50)) ?>...</td>
                                    <td>
                                        <span class="badge status-<?= $request['status'] ?>">
                                            <?= ucfirst($request['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($request['serial_number']): ?>
                                            <span class="badge bg-success fs-6"><?= $request['serial_number'] ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Awaiting Assignment</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('M d, Y H:i', strtotime($request['created_at'])) ?></td>
                                    <td><?= date('M d, Y H:i', strtotime($request['updated_at'])) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                        <h5>No blood requests found</h5>
                        <p class="text-muted">You haven't made any blood requests yet.</p>
                        <a href="donor.php" class="btn btn-danger">
                            <i class="fas fa-tint me-2"></i>Request Blood
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>