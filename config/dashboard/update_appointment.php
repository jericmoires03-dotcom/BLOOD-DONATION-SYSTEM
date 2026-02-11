<?php

session_start();
require_once '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['appointment_id']) || !isset($_POST['status'])) {
        $_SESSION['error'] = "Invalid request parameters";
        header("Location: view_appointments.php");
        exit;
    }

    $appointment_id = (int)$_POST['appointment_id'];
    $status = $_POST['status'];
    
    // Validate status
    if (!in_array($status, ['Completed', 'Cancelled'])) {
        $_SESSION['error'] = "Invalid status";
        header("Location: view_appointments.php");
        exit;
    }
    
    // Update the appointment status
    $stmt = $conn->prepare("UPDATE donor_appointments SET status = ? WHERE id = ? AND status = 'Scheduled'");
    $stmt->bind_param("si", $status, $appointment_id);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = $status === 'Completed' ? 'Appointment marked as completed' : 'Appointment cancelled';
        $_SESSION['success'] = $message;
    } else {
        $_SESSION['error'] = "Error updating appointment or appointment already processed";
    }
    
    $stmt->close();
    header("Location: view_appointments.php");
    exit;
} else {
    $_SESSION['error'] = "Invalid request method";
    header("Location: view_appointments.php");
    exit;
}