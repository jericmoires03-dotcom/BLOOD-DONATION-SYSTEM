<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unit_id'])) {
    $unit_id = intval($_POST['unit_id']);
    
    $sql = "DELETE FROM blood_units WHERE unit_id = $unit_id";
    $result = $conn->query($sql);
    
    if ($result && $conn->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Blood unit deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
exit;
?>
