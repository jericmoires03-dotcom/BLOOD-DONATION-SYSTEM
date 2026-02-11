<?php
// Handle donor blood requests (separate from donor.php)
ob_start();
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Donor') {
    header("Location: ../../login.php");
    exit;
}

require_once '../db.php';

$user_id = (int) $_SESSION['user_id'];

// Get donor_id and default blood type
$donor_query = $conn->prepare("SELECT d.donor_id, d.blood_type FROM donors d JOIN users u ON d.user_id = u.user_id WHERE u.user_id = ?");
$donor_query->bind_param("i", $user_id);
$donor_query->execute();
$donor = $donor_query->get_result()->fetch_assoc();

if (!$donor) {
    $_SESSION['request_error'] = "Donor profile not found.";
    header("Location: donor.php#request-blood");
    exit;
}

$donor_id = (int) $donor['donor_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_blood'])) {
    $requested_blood_type = trim($_POST['request_blood_type'] ?? $donor['blood_type']);
    $requested_quantity   = (int) ($_POST['request_quantity'] ?? 0);
    $request_notes        = trim($_POST['request_notes'] ?? '');
    $urgency              = trim($_POST['urgency'] ?? 'normal');

    if ($requested_quantity <= 0) {
        $_SESSION['request_error'] = "Please provide a valid quantity in milliliters.";
        header("Location: donor.php#request-blood");
        exit;
    }

    $insert = $conn->prepare("INSERT INTO donor_blood_request (donor_id, blood_type, quantity, reason, urgency, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
    if ($insert) {
        $insert->bind_param("isiss", $donor_id, $requested_blood_type, $requested_quantity, $request_notes, $urgency);
        if ($insert->execute()) {
            $_SESSION['request_success'] = "Your blood request has been submitted successfully and is pending admin review.";
        } else {
            error_log('Blood request execute error: ' . $insert->error);
            $_SESSION['request_error'] = "Unable to submit your request. Please try again.";
        }
        $insert->close();
    } else {
        error_log('Blood request prepare error: ' . $conn->error);
        $_SESSION['request_error'] = "Unable to prepare the request. Please try again.";
    }
}

// Redirect back to donor dashboard
header("Location: donor.php#request-blood");
exit;

// Fallback
ob_end_flush();