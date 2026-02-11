<?php
session_start();
?>
<!DOCTYPE html>
<html>
<head><title>Simple Test</title></head>
<body>
<h1>SUCCESS - No Redirects!</h1>
<p>Session User ID: <?= $_SESSION['user_id'] ?? 'NOT SET' ?></p>
<p>Session Role: <?= $_SESSION['role'] ?? 'NOT SET' ?></p>
</body>
</html>
