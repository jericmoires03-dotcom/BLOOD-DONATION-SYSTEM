<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Staff') {
    header("Location: ../../login.php");
    exit;
}
require_once '../db. php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = intval($_POST['request_id']);
    $request_type = $conn->real_escape_string($_POST['request_type']);
    
    if ($request_type === 'donor') {
        $stmt = $conn->prepare("UPDATE donor_blood_request SET status = 'rejected', processed_by = ?, updated_at = NOW() WHERE request_id = ?");
        $stmt->bind_param("ii", $_SESSION['user_id'], $request_id);
    } else if ($request_type === 'hospital') {
        $stmt = $conn->prepare("UPDATE hospital_blood_request SET status = 'rejected', updated_at = NOW() WHERE request_id = ?");
        $stmt->bind_param("i", $request_id);
    } else {
        header("Location: manage_blood_requests.php? error=Invalid request type");
        exit;
    }
    
    if ($stmt->execute()) {
        header("Location: manage_blood_requests.php?success=Request has been rejected");
    } else {
        header("Location: manage_blood_requests.php?error=Failed to reject request");
    }
    $stmt->close();
} else {
    header("Location:  manage_blood_requests.php");
}
exit;
?>