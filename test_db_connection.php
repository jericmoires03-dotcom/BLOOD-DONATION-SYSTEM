<?php
require_once 'config/db.php';

// Check if donor_blood_request table exists
$result = $conn->query("SHOW TABLES LIKE 'donor_blood_request'");
if ($result->num_rows > 0) {
    echo "✓ Table 'donor_blood_request' exists<br><br>";
    
    // Show table structure
    echo "Table structure:<br>";
    $columns = $conn->query("DESCRIBE donor_blood_request");
    while ($col = $columns->fetch_assoc()) {
        echo "- {$col['Field']} ({$col['Type']})<br>";
    }
} else {
    echo "✗ Table 'donor_blood_request' does NOT exist<br>";
    echo "Creating table...<br>";
    
    $create_table = "CREATE TABLE IF NOT EXISTS donor_blood_request (
        request_id INT AUTO_INCREMENT PRIMARY KEY,
        donor_id INT NOT NULL,
        blood_type VARCHAR(5) NOT NULL,
        quantity INT NOT NULL,
        reason TEXT NOT NULL,
        urgency ENUM('normal', 'urgent', 'critical') DEFAULT 'normal',
        status ENUM('pending', 'approved', 'fulfilled', 'rejected') DEFAULT 'pending',
        serial_number VARCHAR(50) NULL,
        processed_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (donor_id) REFERENCES donors(donor_id) ON DELETE CASCADE
    )";
    
    if ($conn->query($create_table)) {
        echo "✓ Table created successfully!";
    } else {
        echo "✗ Error creating table: " . $conn->error;
    }
}
?>
