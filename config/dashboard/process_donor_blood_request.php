<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Donor') {
    header("Location: /login.php");
    exit;
}

// Adjust this path if db.php is not in /config/db.php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donor_id   = intval($_POST['donor_id']);
    $blood_type = $conn->real_escape_string($_POST['blood_type']);
    $quantity   = intval($_POST['quantity']);
    $reason     = $conn->real_escape_string($_POST['reason']);
    $urgency    = isset($_POST['urgency']) ? $conn->real_escape_string($_POST['urgency']) : 'normal';

    // Validate inputs
    if (empty($blood_type) || empty($quantity) || empty($reason)) {
        header("Location: /config/dashboard/donor.php?error=All+fields+are+required");
        exit;
    }
    if ($quantity < 100 || $quantity > 450) {
        header("Location: /config/dashboard/donor.php?error=Quantity+must+be+between+100ml+and+450ml");
        exit;
    }

    // Ensure table exists
    $conn->query("CREATE TABLE IF NOT EXISTS donor_blood_request (
        request_id INT(11) NOT NULL AUTO_INCREMENT,
        donor_id INT(11) DEFAULT NULL,
        blood_type VARCHAR(5) DEFAULT NULL,
        quantity INT(11) DEFAULT NULL,
        reason TEXT DEFAULT NULL,
        urgency ENUM('normal','urgent','critical') DEFAULT 'normal',
        status ENUM('pending','approved','fulfilled','rejected') DEFAULT 'pending',
        processed_by INT(11) DEFAULT NULL,
        serial_number VARCHAR(50) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (request_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Insert
    $stmt = $conn->prepare("INSERT INTO donor_blood_request (donor_id, blood_type, quantity, reason, urgency, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
    $stmt->bind_param("isiss", $donor_id, $blood_type, $quantity, $reason, $urgency);

    if ($stmt->execute()) {
        // Notify admins/staff if notifications table exists
        $notification_check = $conn->query("SHOW TABLES LIKE 'notifications'");
        if ($notification_check && $notification_check->num_rows > 0) {
            $admins = $conn->query("SELECT user_id FROM users WHERE role IN ('Admin','Staff')");
            while ($admin = $admins->fetch_assoc()) {
                $message = "New blood request from donor for {$blood_type} ({$quantity}ml) - Urgency: " . ucfirst($urgency);
                $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, created_at) VALUES (?, ?, NOW())");
                if ($notify_stmt) {
                    $notify_stmt->bind_param("is", $admin['user_id'], $message);
                    $notify_stmt->execute();
                }
            }
        }
        header("Location: /config/dashboard/donor.php?success=Blood+request+submitted+successfully");
    } else {
        header("Location: /config/dashboard/donor.php?error=Failed+to+submit+request.+Please+try+again");
    }
    exit;
}

// If not POST, redirect back
header("Location: /config/dashboard/donor.php");
exit;