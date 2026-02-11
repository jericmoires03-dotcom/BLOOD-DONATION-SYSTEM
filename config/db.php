<?php
$host = 'sql304.byetcluster.com';
$db = 'if0_40601570_kidapawan_city2025';
$user = 'if0_40601570';
$pass = 'hyh7jDenqZtIZ7';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>

