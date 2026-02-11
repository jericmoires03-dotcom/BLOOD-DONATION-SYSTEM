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
        if ($_POST['action'] === 'send') {
            $hospital_id = intval($_POST['hospital_id']);
            $message = $conn->real_escape_string($_POST['message']);
            $sender_id = $_SESSION['user_id'];
            
            $stmt = $conn->prepare("INSERT INTO hospital_messages (hospital_id, sender_id, sender_type, message, is_read, created_at) VALUES (?, ?, 'admin', ?, 0, NOW())");
            $stmt->bind_param("iis", $hospital_id, $sender_id, $message);
            
            if ($stmt->execute()) {
                header("Location:  hospital_messages.php?success=Message sent successfully");
            } else {
                header("Location: hospital_messages.php?error=Failed to send message");
            }
            exit;
        } elseif ($_POST['action'] === 'mark_read') {
            $message_id = intval($_POST['message_id']);
            
            $stmt = $conn->prepare("UPDATE hospital_messages SET is_read = 1 WHERE message_id = ?");
            $stmt->bind_param("i", $message_id);
            $stmt->execute();
            
            header("Location: hospital_messages. php?success=Message marked as read");
            exit;
        }
    }
}

// Get all hospitals for dropdown
$hospitals = $conn->query("SELECT * FROM hospital_partners WHERE status = 'active' ORDER BY hospital_name");

// Get filter
$filter_hospital = isset($_GET['hospital_id']) ? intval($_GET['hospital_id']) : 0;

// Get messages
if ($filter_hospital > 0) {
    $messages_query = $conn->prepare("SELECT hm.*, hp.hospital_name, u.name as sender_name 
        FROM hospital_messages hm 
        LEFT JOIN hospital_partners hp ON hm.hospital_id = hp.hospital_id 
        LEFT JOIN users u ON hm.sender_id = u.user_id 
        WHERE hm.hospital_id = ? 
        ORDER BY hm.created_at DESC");
    $messages_query->bind_param("i", $filter_hospital);
    $messages_query->execute();
    $messages = $messages_query->get_result();
} else {
    $messages = $conn->query("SELECT hm.*, hp.hospital_name, u. name as sender_name 
        FROM hospital_messages hm 
        LEFT JOIN hospital_partners hp ON hm.hospital_id = hp.hospital_id 
        LEFT JOIN users u ON hm.sender_id = u.user_id 
        ORDER BY hm.created_at DESC");
}

$success_message = isset($_GET['success']) ? $_GET['success'] : '';
$error_message = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Messages - Admin</title>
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
        .message-unread {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
        }
        .message-read {
            background-color: #fff;
        }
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
            <!-- Compose Message -->
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-paper-plane me-2"></i>Send Message</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="send">
                            <div class="mb-3">
                                <label for="hospital_id" class="form-label">Select Hospital <span class="text-danger">*</span></label>
                                <select class="form-select" id="hospital_id" name="hospital_id" required>
                                    <option value="">Choose Hospital... </option>
                                    <?php 
                                    $hospitals->data_seek(0);
                                    while ($hospital = $hospitals->fetch_assoc()): 
                                    ?>
                                    <option value="<?php echo $hospital['hospital_id']; ?>"><?php echo htmlspecialchars($hospital['hospital_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="message" name="message" rows="5" required placeholder="Type your message here..."></textarea>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-info">
                                    <i class="fas fa-paper-plane me-2"></i>Send Message
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Filter -->
                <div class="card mt-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filter Messages</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET">
                            <div class="mb-3">
                                <label for="filter_hospital" class="form-label">By Hospital</label>
                                <select class="form-select" id="filter_hospital" name="hospital_id" onchange="this. form.submit()">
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
                        </form>
                    </div>
                </div>
            </div>

            <!-- Messages List -->
            <div class="col-md-8 mb-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-envelope me-2"></i>Messages</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($messages && $messages->num_rows > 0): ?>
                        <div class="list-group">
                            <?php while ($msg = $messages->fetch_assoc()): ?>
                            <div class="list-group-item <?php echo $msg['is_read'] ? 'message-read' : 'message-unread'; ?> mb-2 rounded">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">
                                            <i class="fas fa-hospital me-1 text-primary"></i>
                                            <?php echo htmlspecialchars($msg['hospital_name'] ?  $msg['hospital_name'] :  'Unknown Hospital'); ?>
                                        </h6>
                                        <small class="text-muted">
                                            From: <?php echo ucfirst($msg['sender_type']); ?> 
                                            <?php if ($msg['sender_name']): ?>(<?php echo htmlspecialchars($msg['sender_name']); ?>)<?php endif; ?>
                                            | <?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?>
                                        </small>
                                    </div>
                                    <div>
                                        <?php if (! $msg['is_read']): ?>
                                        <form method="POST" style="display:  inline;">
                                            <input type="hidden" name="action" value="mark_read">
                                            <input type="hidden" name="message_id" value="<?php echo $msg['message_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="fas fa-check"></i> Mark Read
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <span class="badge bg-success"><i class="fas fa-check"></i> Read</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-envelope-open fa-4x text-muted mb-3"></i>
                            <h5>No Messages</h5>
                            <p class="text-muted">Start a conversation with a hospital partner</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min. js"></script>
</body>
</html>