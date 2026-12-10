
<?php
// CHANGE THESE VALUES using your InfinityFree database details.
$host = "sql105.infinityfree.com";
$user = "if0_43542346";
$pass = "Yb170107";
$db   = "if0_43542346_shopdb";

// Use a private one-time token.
$secret = "ShopImport_92xK7mP4vQ8";

if (!isset($_GET["key"]) || !hash_equals($secret, $_GET["key"])) {
    http_response_code(403);
    exit("Access denied");
}

set_time_limit(300);

$file = __DIR__ . "/online_shopping_maria.sql";

if (!file_exists($file)) {
    exit("SQL file not found.");
}

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    exit("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$sql = file_get_contents($file);

// Remove database creation and USE statements from the local dump.
$sql = preg_replace(
    '/CREATE DATABASE.*?;\s*/is',
    '',
    $sql
);

$sql = preg_replace(
    '/^\s*USE\s+[`"]?[^;]+;\s*/im',
    '',
    $sql
);

if (!$conn->multi_query($sql)) {
    exit("Import failed: " . htmlspecialchars($conn->error));
}

do {
    if ($result = $conn->store_result()) {
        $result->free();
    }

    if ($conn->errno) {
        exit("Import failed: " . htmlspecialchars($conn->error));
    }
} while ($conn->more_results() && $conn->next_result());

echo "Database import completed. Check your database tables.";

$conn->close();
?>
