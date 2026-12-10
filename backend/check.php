
<?php

$conn = new mysqli("127.0.0.1", "root", "", "", 3306);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>PHP MySQL Connection Successful</h2>";
$result = $conn->query(
    "SELECT @@datadir AS data_directory"
);

print_r($result->fetch_assoc());
$result = $conn->query("SELECT @@hostname AS hostname, @@port AS port, VERSION() AS version");

$row = $result->fetch_assoc();

echo "<pre>";
print_r($row);
echo "</pre>";

$result = $conn->query("SHOW DATABASES");

echo "<h3>Databases visible to PHP:</h3>";

while ($row = $result->fetch_assoc()) {
    echo $row["Database"] . "<br>";
}

?>

