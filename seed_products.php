
<?php
require_once __DIR__ . "/backend/db.php";

// Change this key before running the script
$secret = "ShopEase-Seed-2026-Change-This-Key";

if (!isset($_GET["key"]) ||
    !hash_equals($secret, $_GET["key"])) {
    http_response_code(403);
    exit("Access denied.");
}

// Product format:
// name, category, description, price, stock, image

$products = [

    // EXISTING PRODUCTS - UPDATE THEIR IMAGES
    ["Casual Sandals","Footwear","Daily wear sandals",699,28,
    "https://images.unsplash.com/photo-1603487742131-4160ec999306?w=900"],

    ["Sports Shoes","Footwear","Comfortable running shoes",1799,22,
    "https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=900"],

    ["Electric Kettle","Home Appliances","1.5 litre electric kettle",999,18,
    "https://images.unsplash.com/photo-1594213114663-d94db9b1712e?w=900"],

    ["Python Programming","Books","Python learning guide",550,35,
    "https://images.unsplash.com/photo-1512820790803-83ca734da794?w=900"],

    ["DBMS Fundamentals","Books","Database management textbook",650,30,
    "https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=900"],

    ["Denim Jeans","Fashion","Regular fit denim jeans",1299,20,
    "https://images.unsplash.com/photo-1542272604-787c3835535d?w=900"],

    ["Cotton T-Shirt","Fashion","Premium cotton T-shirt",499,50,
    "https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=900"],

    ["Wireless Mouse","Electronics","Optical wireless mouse",599,40,
    "https://images.unsplash.com/photo-1527814050087-3793815479db?w=900"],

    ["Smart Watch","Electronics","Digital smart watch",2499,15,
    "https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=900"],

    ["Wireless Headphones","Electronics","Bluetooth headphones",1999,25,
    "https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=900"],

    // NEW PRODUCTS
    ["Android 5G Smartphone","Electronics","Fast 5G smartphone",15999,12,
    "https://images.unsplash.com/photo-1511706627302-8b4a7e5e4d5d?w=900"],

    ["Premium 5G Smartphone","Electronics","Premium smartphone with advanced camera",24999,10,
    "https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=900"],

    ["Laptop","Electronics","Powerful laptop for work and study",45999,8,
    "https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=900"],

    ["Tablet","Electronics","Portable touchscreen tablet",12999,14,
    "https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=900"],

    ["Bluetooth Speaker","Electronics","Portable wireless speaker",1499,20,
    "https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=900"],

    ["Wireless Earbuds","Electronics","Compact wireless earbuds",1299,30,
    "https://images.unsplash.com/photo-1606220945770-b5b6c2c55bf1?w=900"],

    ["Backpack","Accessories","Everyday travel backpack",899,25,
    "https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=900"],

    ["Sunglasses","Accessories","Stylish everyday sunglasses",799,20,
    "https://images.unsplash.com/photo-1511499767150-a48a237f0083?w=900"],

    ["Digital Camera","Electronics","Digital camera for photography",28999,6,
    "https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=900"],

    ["Power Bank","Electronics","Portable mobile charging power bank",999,25,
    "https://images.unsplash.com/photo-1609592806596-b43badae?w=900"]
];

$categoryStmt = $conn->prepare(
    "SELECT category_id FROM categories WHERE category_name=? LIMIT 1"
);

$categoryInsert = $conn->prepare(
    "INSERT INTO categories (category_name) VALUES (?)"
);

$updateStmt = $conn->prepare(
    "UPDATE products SET image=? WHERE product_name=?"
);

$insertStmt = $conn->prepare(
    "INSERT INTO products
    (category_id,product_name,description,price,stock,image)
    VALUES (?,?,?,?,?,?)"
);

$added = 0;
$updated = 0;

foreach ($products as $p) {

    [$name,$category,$description,$price,$stock,$image] = $p;

    // Find or create category
    $categoryStmt->bind_param("s", $category);
    $categoryStmt->execute();
    $categoryResult = $categoryStmt->get_result();
    $categoryRow = $categoryResult->fetch_assoc();

    if (!$categoryRow) {
        $categoryInsert->bind_param("s", $category);
        $categoryInsert->execute();
        $categoryId = $conn->insert_id;
    } else {
        $categoryId = $categoryRow["category_id"];
    }

    // Update image if product already exists
    $updateStmt->bind_param("ss", $image, $name);
    $updateStmt->execute();

    if ($updateStmt->affected_rows > 0) {
        $updated++;
        continue;
    }

    // Check whether product already exists
    $check = $conn->prepare(
        "SELECT product_id FROM products WHERE product_name=? LIMIT 1"
    );
    $check->bind_param("s", $name);
    $check->execute();
    $exists = $check->get_result()->fetch_assoc();
    $check->close();

    if ($exists) {
        continue;
    }

    $insertStmt->bind_param(
        "issdis",
        $categoryId,
        $name,
        $description,
        $price,
        $stock,
        $image
    );

    $insertStmt->execute();
    $added++;
}

echo "ShopEase products updated successfully!<br>";
echo "New products added: " . $added . "<br>";
echo "Existing product images updated: " . $updated . "<br>";
echo "IMPORTANT: Delete seed_products.php now.";

?>
