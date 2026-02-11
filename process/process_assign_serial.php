<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Staff') {
    header("Location: ../../login.php");
    exit;
}
require_once '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = intval($_POST['request_id']);
    $request_type = $_POST['request_type'];
    $serial_number = $conn->real_escape_string($_POST['serial_number']);
    $status = $conn->real_escape_string($_POST['status']);
    $processed_by = intval($_POST['processed_by']);
    
    if (empty($serial_number)) {
        header("Location: staff. php?error=Serial+number+is+required");
        exit;
    }
    
    $success = false;
    
    if ($request_type === 'donor') {
        $stmt = $conn->prepare("UPDATE donor_blood_request SET serial_number = ?, status = ?, processed_by = ?, updated_at = NOW() WHERE request_id = ?");
        $stmt->bind_param("ssii", $serial_number, $status, $processed_by, $request_id);
        $success = $stmt->execute();
    } elseif ($request_type === 'hospital') {
        $stmt = $conn->prepare("UPDATE hospital_blood_request SET serial_number = ?, status = ?, updated_at = NOW() WHERE request_id = ?");
        $stmt->bind_param("ssi", $serial_number, $status, $request_id);
        $success = $stmt->execute();
    }
    
    if ($success) {
        header("Location: staff.php?success=Serial+number+assigned+successfully");
    } else {
        header("Location: staff.php?error=Failed+to+assign+serial+number");
    }
    exit;
}

header("Location: staff.php");
exit;
?>