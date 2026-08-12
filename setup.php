<?php
// setup.php - Run this ONCE after importing database.sql
// Then DELETE this file immediately!
require_once 'database.php';
$db = getDB();

// Hash the admin password properly
$hash = password_hash('admin123', PASSWORD_BCRYPT);
$stmt = $db->prepare("UPDATE users SET password = ? WHERE email = 'admin@sajilobazar.com'");
$stmt->bind_param('s', $hash);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo "<h2 style='color:green;font-family:sans-serif'>✅ Setup complete!</h2>";
    echo "<p style='font-family:sans-serif'>Admin password has been set to: <strong>admin123</strong></p>";
    echo "<p style='font-family:sans-serif'>Email: <strong>admin@sajilobazar.com</strong></p>";
    echo "<p style='font-family:sans-serif;color:red'><strong>⚠️ Delete this file (setup.php) now for security!</strong></p>";
    echo "<a href='login.php' style='font-family:sans-serif'>Go to Login →</a>";
} else {
    echo "<h2 style='color:red;font-family:sans-serif'>❌ No rows updated.</h2>";
    echo "<p style='font-family:sans-serif'>Make sure you imported database.sql first.</p>";
}
?>
