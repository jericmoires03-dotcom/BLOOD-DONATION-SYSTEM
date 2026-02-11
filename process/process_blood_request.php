<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Seeker') {
    header("Location: ../login.php");
    exit;
}

require_once '../config/db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_id = $_SESSION['user_id'];
    
    // Get seeker_id
    $seeker_result = $conn->query("SELECT seeker_id FROM seekers WHERE user_id = $user_id");
    if (!$seeker_result || $seeker_result->num_rows == 0) {
        $_SESSION['error_message'] = "Seeker profile not found";
        header("Location: ../config/dashboard/seeker.php");
        exit;
    }
    
    $seeker = $seeker_result->fetch_assoc();
    $seeker_id = $seeker['seeker_id'];
    
    $blood_type = $conn->real_escape_string($_POST['blood_type']);
    $units_needed = intval($_POST['units_needed']);
    $reason = $conn->real_escape_string($_POST['reason']);
    $quantity = $units_needed;
    
    $sql = "INSERT INTO blood_requests (seeker_id, required_blood_type, quantity, request_date, fulfilled_status, reason, units_needed) 
            VALUES ($seeker_id, '$blood_type', $quantity, NOW(), 0, '$reason', $units_needed)";
    
    if ($conn->query($sql)) {
        $_SESSION['success_message'] = "Blood request submitted successfully!";
        header("Location: ../config/dashboard/seeker.php");
    } else {
        $_SESSION['error_message'] = "Failed to submit request: " . $conn->error;
        header("Location: ../config/dashboard/seeker.php");
    }
} else {
    header("Location: ../config/dashboard/seeker.php");
}
exit;
?>
