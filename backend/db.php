
<?php

$host = "sql105.infinityfree.com";
$username = "if0_43542346";
$password = "Yb170107";
$database = "if0_43542346_shopdb";

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);

if ($conn->connect_error) {
    die("Database connection failed.");
}

$conn->set_charset("utf8mb4");

?>
