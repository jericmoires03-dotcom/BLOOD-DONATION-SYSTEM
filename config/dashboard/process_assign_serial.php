<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Staff') {
    header("Location: ../../login.php");
    exit;
}
require_once '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = intval($_POST['request_id']);
    $request_type = $_POST['request_type']; // 'donor' or 'hospital'
    $serial_number = trim($_POST['serial_number']);
    $status = $_POST['status'];
    $processed_by = intval($_POST['processed_by']);

    if (empty($serial_number)) {
        $_SESSION['error'] = "Serial number is required";
        header("Location: staff.php");
        exit;
    }

    if ($request_type === 'donor') {
        $stmt = $conn->prepare("UPDATE donor_blood_request SET serial_number = ?, status = ?, processed_by = ?, updated_at = NOW() WHERE request_id = ?");
        $stmt->bind_param("ssii", $serial_number, $status, $processed_by, $request_id);
    } elseif ($request_type === 'hospital') {
        $stmt = $conn->prepare("UPDATE hospital_blood_request SET serial_number = ?, status = ?, updated_at = NOW() WHERE request_id = ?");
        $stmt->bind_param("ssi", $serial_number, $status, $request_id);
    }

    if ($stmt->execute()) {
        $_SESSION['success'] = "Serial number assigned successfully and status updated to " . ucfirst($status);
    } else {
        $_SESSION['error'] = "Failed to assign serial number";
    }
    $stmt->close();
}

header("Location: staff.php");
exit;
?>
