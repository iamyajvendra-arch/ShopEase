<?php
require_once __DIR__ . "/backend/db.php";

$email = "yajvendrabhadoria17@gmail.com";

// CHANGE THIS to a new password of your choice
$newPassword = "Yb@171717";

$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "UPDATE users SET password = ?, role = 'admin' WHERE email = ?"
);

$stmt->bind_param("ss", $hashedPassword, $email);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo "Admin account updated successfully!";
} else {
    echo "No account updated. Check whether this email is registered.";
}

$stmt->close();
$conn->close();
?>