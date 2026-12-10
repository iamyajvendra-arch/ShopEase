
<?php
require_once __DIR__ . "/backend/db.php";

$key = "12345";

if (!isset($_GET["key"]) ||
    !hash_equals($key, $_GET["key"])) {
    http_response_code(403);
    exit("Access denied.");
}

$images = [
    "Electric Kettle" =>
    "https://images.unsplash.com/photo-1597439651585-2f5b7e314e8f?w=900&auto=format",

    "Android 5G Smartphone" =>
    "https://images.unsplash.com/photo-1502201563651-826cbb30c3dd?w=900&auto=format",

    "Power Bank" =>
    "https://images.unsplash.com/photo-1564286026507-03875c383229?w=900&auto=format"
];

$stmt = $conn->prepare(
    "UPDATE products SET image=? WHERE product_name=?"
);

foreach ($images as $name => $image) {
    $stmt->bind_param("ss", $image, $name);
    $stmt->execute();

    echo htmlspecialchars($name) .
         " : " . ($stmt->affected_rows >= 0
         ? "Update checked"
         : "Not updated") . "<br>";
}

echo "<br>Image update process completed.";
?>
