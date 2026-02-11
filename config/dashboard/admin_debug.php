<?php
session_start();

echo "<h3>Debug Info:</h3>";
echo "<pre>";
echo "Session exists: " . (isset($_SESSION['user_id']) ? 'YES' : 'NO') . "\n";
echo "Role exists: " . (isset($_SESSION['role']) ? 'YES' : 'NO') . "\n";
echo "Role value: " . ($_SESSION['role'] ?? 'NOT SET') . "\n";
echo "Role lowercase: " . (isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : 'NOT SET') . "\n";
echo "Is admin: " . ((isset($_SESSION['role']) && strtolower(trim($_SESSION['role'])) === 'admin') ? 'YES' : 'NO') . "\n";
echo "</pre>";

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    echo "<p style='color:red;'>Would redirect to login - missing session</p>";
    exit;
}

$user_role = strtolower(trim($_SESSION['role']));
if ($user_role !== 'admin') {
    echo "<p style='color:red;'>Would redirect to login - not admin (role is: $user_role)</p>";
    exit;
}

echo "<p style='color:green;'>All checks passed! Admin dashboard would load here.</p>";
?>
