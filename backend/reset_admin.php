
<?php
require_once "db.php";

// CHANGE THIS to the exact email of your admin account
$email = "admin@gmail.com";

// New admin password
$newPassword = "Admin@123";

$hash = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "UPDATE users SET password = ?, role = 'admin' WHERE email = ?"
);

$stmt->bind_param("ss", $hash, $email);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo "Admin password successfully reset!";
    echo "<br>Email: " . htmlspecialchars($email);
    echo "<br>Password: Admin@123";
} else {
    echo "No account updated. Check whether this email exists in your users table.";
}
?>
