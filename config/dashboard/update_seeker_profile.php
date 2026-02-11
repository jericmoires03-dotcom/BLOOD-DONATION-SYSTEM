<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Seeker') {
    header("Location: ../../login.php");
    exit;
}

require_once '../db.php';

$user_id = $_SESSION['user_id'];

// Get seeker information
$seeker_query = $conn->prepare("SELECT s.*, u.name, u.email, u.contact_no FROM seekers s JOIN users u ON s.user_id = u.user_id WHERE u.user_id = ?");
$seeker_query->bind_param("i", $user_id);
$seeker_query->execute();
$seeker = $seeker_query->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Profile - Blood Bank System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Update Seeker Profile</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['success'])): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($_GET['success']) ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($_GET['error']) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="../../process/update_seeker_profile.php">
                            <input type="hidden" name="seeker_id" value="<?= $seeker['seeker_id'] ?>">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Name *</label>
                                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($seeker['name']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($seeker['email']) ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Contact Number *</label>
                                    <input type="text" name="contact_no" class="form-control" value="<?= htmlspecialchars($seeker['contact_no']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Required Blood Type *</label>
                                    <select class="form-select" name="required_blood_type" required>
                                        <option value="">Select Blood Type</option>
                                        <option value="A+" <?= $seeker['required_blood_type'] == 'A+' ? 'selected' : '' ?>>A+</option>
                                        <option value="A-" <?= $seeker['required_blood_type'] == 'A-' ? 'selected' : '' ?>>A-</option>
                                        <option value="B+" <?= $seeker['required_blood_type'] == 'B+' ? 'selected' : '' ?>>B+</option>
                                        <option value="B-" <?= $seeker['required_blood_type'] == 'B-' ? 'selected' : '' ?>>B-</option>
                                        <option value="AB+" <?= $seeker['required_blood_type'] == 'AB+' ? 'selected' : '' ?>>AB+</option>
                                        <option value="AB-" <?= $seeker['required_blood_type'] == 'AB-' ? 'selected' : '' ?>>AB-</option>
                                        <option value="O+" <?= $seeker['required_blood_type'] == 'O+' ? 'selected' : '' ?>>O+</option>
                                        <option value="O-" <?= $seeker['required_blood_type'] == 'O-' ? 'selected' : '' ?>>O-</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Location</label>
                                <input type="text" class="form-control" name="location" value="<?= htmlspecialchars(isset($seeker['location']) ? $seeker['location'] : '') ?>" placeholder="Enter your location">
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="seeker.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                                </a>
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-save me-2"></i>Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>