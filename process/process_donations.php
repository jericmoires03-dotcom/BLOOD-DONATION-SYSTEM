<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['Admin', 'Staff'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_unit'])) {
    $unit_id = $_POST['unit_id'];
    $test_results = $_POST['test_results'];
    $notes = $_POST['notes'] ?? '';
    $processed_by = $_SESSION['user_id'];
    
    try {
        $stmt = $conn->prepare("UPDATE blood_units SET test_results = ?, processed_by = ? WHERE unit_id = ?");
        $stmt->bind_param("sii", $test_results, $processed_by, $unit_id);
        
        if ($stmt->execute()) {
            if ($test_results === 'Safe') {
                $conn->query("UPDATE blood_units SET available_status = 1 WHERE unit_id = $unit_id");
            } else {
                $conn->query("UPDATE blood_units SET available_status = 0 WHERE unit_id = $unit_id");
            }
            
            $_SESSION['success'] = "Blood unit #$unit_id processed successfully as $test_results";
        } else {
            $_SESSION['error'] = "Failed to process blood unit";
        }
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header("Location: ../config/dashboard/process_donations.php");
    exit;
}

header("Location: ../config/dashboard/process_donations.php");
exit;
