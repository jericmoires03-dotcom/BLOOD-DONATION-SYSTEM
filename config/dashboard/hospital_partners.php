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
        if ($_POST['action'] === 'add') {
            $hospital_name = $conn->real_escape_string($_POST['hospital_name']);
            $address = $conn->real_escape_string($_POST['address']);
            $contact_no = $conn->real_escape_string($_POST['contact_no']);
            $email = $conn->real_escape_string($_POST['email']);
            $contact_person = $conn->real_escape_string($_POST['contact_person']);
            
            $stmt = $conn->prepare("INSERT INTO hospital_partners (hospital_name, address, contact_no, email, contact_person, status, created_at) VALUES (?, ?, ?, ?, ?, 'active', NOW())");
            $stmt->bind_param("sssss", $hospital_name, $address, $contact_no, $email, $contact_person);
            
            if ($stmt->execute()) {
                header("Location: hospital_partners.php?success=Hospital+partner+added+successfully");
            } else {
                header("Location:  hospital_partners.php?error=Failed+to+add+hospital+partner");
            }
            exit;
        } elseif ($_POST['action'] === 'update_status') {
            $hospital_id = intval($_POST['hospital_id']);
            $status = $conn->real_escape_string($_POST['status']);
            
            $stmt = $conn->prepare("UPDATE hospital_partners SET status = ? WHERE hospital_id = ?");
            $stmt->bind_param("si", $status, $hospital_id);
            
            if ($stmt->execute()) {
                header("Location: hospital_partners.php?success=Hospital+status+updated");
            } else {
                header("Location: hospital_partners.php?error=Failed+to+update+status");
            }
            exit;
        } elseif ($_POST['action'] === 'delete') {
            $hospital_id = intval($_POST['hospital_id']);
            
            $stmt = $conn->prepare("DELETE FROM hospital_partners WHERE hospital_id = ?");
            $stmt->bind_param("i", $hospital_id);
            
            if ($stmt->execute()) {
                header("Location: hospital_partners.php?success=Hospital+partner+deleted");
            } else {
                header("Location: hospital_partners.php?error=Failed+to+delete");
            }
            exit;
        } elseif ($_POST['action'] === 'edit') {
            $hospital_id = intval($_POST['hospital_id']);
            $hospital_name = $conn->real_escape_string($_POST['hospital_name']);
            $address = $conn->real_escape_string($_POST['address']);
            $contact_no = $conn->real_escape_string($_POST['contact_no']);
            $email = $conn->real_escape_string($_POST['email']);
            $contact_person = $conn->real_escape_string($_POST['contact_person']);
            
            $stmt = $conn->prepare("UPDATE hospital_partners SET hospital_name=?, address=?, contact_no=?, email=?, contact_person=? WHERE hospital_id=?");
            $stmt->bind_param("sssssi", $hospital_name, $address, $contact_no, $email, $contact_person, $hospital_id);
            
            if ($stmt->execute()) {
                header("Location:  hospital_partners.php?success=Hospital+partner+updated");
            } else {
                header("Location: hospital_partners.php?error=Failed+to+update");
            }
            exit;
        }
    }
}

// Get all hospital partners
$hospitals = $conn->query("SELECT * FROM hospital_partners ORDER BY status ASC, hospital_name ASC");

// Get statistics
$total_hospitals = 0;
$active_hospitals = 0;
$inactive_hospitals = 0;

$result = $conn->query("SELECT COUNT(*) as count FROM hospital_partners");
if ($result) $total_hospitals = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM hospital_partners WHERE status='active'");
if ($result) $active_hospitals = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM hospital_partners WHERE status='inactive'");
if ($result) $inactive_hospitals = $result->fetch_assoc()['count'];

$success_message = isset($_GET['success']) ? $_GET['success'] : '';
$error_message = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Partners - Admin</title>
    <link rel="icon" type="image/png" href="../../LOGO.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background:  linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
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
        .stat-card {
            border-left: 4px solid;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .table-hover tbody tr:hover {
            background-color: rgba(220, 38, 38, 0.05);
        }
        .btn-action {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="admin. php">
                <i class="fas fa-tint me-2"></i>Kidapawan Blood Center - Admin
            </a>
            <div class="d-flex align-items-center">
                <a href="admin.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4 px-4">
        <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars(urldecode($success_message)); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars(urldecode($error_message)); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card stat-card border-primary">
                    <div class="card-body text-center">
                        <i class="fas fa-hospital fa-2x text-primary mb-2"></i>
                        <h3 class="text-primary"><?php echo $total_hospitals; ?></h3>
                        <p class="text-muted mb-0">Total Hospitals</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card stat-card border-success">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                        <h3 class="text-success"><?php echo $active_hospitals; ?></h3>
                        <p class="text-muted mb-0">Active Partners</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card stat-card border-secondary">
                    <div class="card-body text-center">
                        <i class="fas fa-pause-circle fa-2x text-secondary mb-2"></i>
                        <h3 class="text-secondary"><?php echo $inactive_hospitals; ?></h3>
                        <p class="text-muted mb-0">Inactive Partners</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-hospital me-2"></i>Hospital Partners Management</h5>
                        <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addHospitalModal">
                            <i class="fas fa-plus me-1"></i>Add New Hospital
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if ($hospitals && $hospitals->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Hospital Name</th>
                                        <th>Address</th>
                                        <th>Contact No</th>
                                        <th>Email</th>
                                        <th>Contact Person</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($hospital = $hospitals->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?php echo $hospital['hospital_id']; ?></strong></td>
                                        <td><strong><?php echo htmlspecialchars($hospital['hospital_name']); ?></strong></td>
                                        <td><small><?php echo htmlspecialchars($hospital['address']); ?></small></td>
                                        <td><?php echo htmlspecialchars($hospital['contact_no']); ?></td>
                                        <td><?php echo htmlspecialchars($hospital['email']); ?></td>
                                        <td><?php echo htmlspecialchars($hospital['contact_person']); ?></td>
                                        <td>
                                            <?php if ($hospital['status'] === 'active'): ?>
                                            <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><small><?php echo date('M d, Y', strtotime($hospital['created_at'])); ?></small></td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-outline-primary btn-action" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editHospitalModal"
                                                    data-id="<?php echo $hospital['hospital_id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($hospital['hospital_name']); ?>"
                                                    data-address="<?php echo htmlspecialchars($hospital['address']); ?>"
                                                    data-contact="<?php echo htmlspecialchars($hospital['contact_no']); ?>"
                                                    data-email="<?php echo htmlspecialchars($hospital['email']); ?>"
                                                    data-person="<?php echo htmlspecialchars($hospital['contact_person']); ?>"
                                                    title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="hospital_id" value="<?php echo $hospital['hospital_id']; ?>">
                                                    <?php if ($hospital['status'] === 'active'): ?>
                                                    <input type="hidden" name="status" value="inactive">
                                                    <button type="submit" class="btn btn-sm btn-outline-warning btn-action" onclick="return confirm('Deactivate this hospital?')" title="Deactivate">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                    <?php else: ?>
                                                    <input type="hidden" name="status" value="active">
                                                    <button type="submit" class="btn btn-sm btn-outline-success btn-action" onclick="return confirm('Activate this hospital?')" title="Activate">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </form>
                                                
                                                <a href="hospital_messages.php?hospital_id=<?php echo $hospital['hospital_id']; ?>" class="btn btn-sm btn-outline-info btn-action" title="Messages">
                                                    <i class="fas fa-envelope"></i>
                                                </a>
                                                
                                                <a href="hospital_blood_requests.php? hospital_id=<?php echo $hospital['hospital_id']; ?>" class="btn btn-sm btn-outline-danger btn-action" title="Blood Requests">
                                                    <i class="fas fa-tint"></i>
                                                </a>
                                                
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="hospital_id" value="<?php echo $hospital['hospital_id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-action" onclick="return confirm('DELETE this hospital partner?')" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-hospital fa-4x text-muted mb-3"></i>
                            <h5>No Hospital Partners Yet</h5>
                            <p class="text-muted">Add your first hospital partner to start coordination</p>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addHospitalModal">
                                <i class="fas fa-plus me-2"></i>Add First Hospital Partner
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addHospitalModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-hospital me-2"></i>Add New Hospital Partner</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hospital Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="hospital_name" required placeholder="Enter hospital name">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Person <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="contact_person" required placeholder="Enter contact person">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="address" rows="2" required placeholder="Enter complete address"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="contact_no" required placeholder="Enter phone number">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" required placeholder="Enter email address">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Add Hospital</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editHospitalModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Hospital Partner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="hospital_id" id="edit_hospital_id">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hospital Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="hospital_name" id="edit_hospital_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Person <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="contact_person" id="edit_contact_person" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="address" id="edit_address" rows="2" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="contact_no" id="edit_contact_no" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" id="edit_email" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning"><i class="fas fa-save me-1"></i>Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        var editModal = document.getElementById('editHospitalModal');
        editModal.addEventListener('show.bs. modal', function(event) {
            var button = event.relatedTarget;
            document.getElementById('edit_hospital_id').value = button.getAttribute('data-id');
            document.getElementById('edit_hospital_name').value = button.getAttribute('data-name');
            document.getElementById('edit_address').value = button.getAttribute('data-address');
            document.getElementById('edit_contact_no').value = button.getAttribute('data-contact');
            document.getElementById('edit_email').value = button.getAttribute('data-email');
            document.getElementById('edit_contact_person').value = button.getAttribute('data-person');
        });
    </script>
</body>
</html>