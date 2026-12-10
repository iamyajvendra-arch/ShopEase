
<?php
session_start();
header("Content-Type: application/json");

require_once "db.php";

function response($success, $message = "", $data = []) {
    echo json_encode([
        "success" => $success,
        "message" => $message,
        "data" => $data
    ]);
    exit;
}

function input($key, $default = "") {
    return $_POST[$key] ?? $default;
}

function loggedIn() {
    return isset($_SESSION["user_id"]);
}

function adminOnly() {
    if (!loggedIn() || ($_SESSION["role"] ?? "") !== "admin") {
        response(false, "Admin access required.");
    }
}

$action = input("action");

try {

    // REGISTER
    if ($action === "register") {
        $name = trim(input("name"));
        $email = trim(input("email"));
        $password = input("password");
        $phone = trim(input("phone"));
        $address = trim(input("address"));

        if (!$name || !$email || strlen($password) < 6) {
            response(false, "Enter all required details. Password must be at least 6 characters.");
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO users (name,email,password,phone,address) VALUES (?,?,?,?,?)"
        );
        $stmt->bind_param("sssss", $name, $email, $hash, $phone, $address);

        if (!$stmt->execute()) {
            response(false, "Email may already be registered.");
        }

        response(true, "Registration successful. Please login.");
    }

    // LOGIN
    if ($action === "login") {
        $email = trim(input("email"));
        $password = input("password");

        $stmt = $conn->prepare(
            "SELECT user_id,name,email,password,role FROM users WHERE email=?"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user || !password_verify($password, $user["password"])) {
            response(false, "Invalid email or password.");
        }

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["name"] = $user["name"];
        $_SESSION["role"] = $user["role"];

        unset($user["password"]);
        response(true, "Login successful.", $user);
    }

    // LOGOUT
    if ($action === "logout") {
        $_SESSION = [];
        session_destroy();
        response(true, "Logged out successfully.");
    }

    // CURRENT USER
    if ($action === "me") {
        if (!loggedIn()) response(false, "Not logged in.");

        response(true, "User details.", [
            "user_id" => $_SESSION["user_id"],
            "name" => $_SESSION["name"],
            "role" => $_SESSION["role"]
        ]);
    }

    // DISPLAY PRODUCTS
    if ($action === "products") {
        $result = $conn->query(
            "SELECT p.product_id,p.product_name,p.description,p.price,
                    p.stock,p.image,c.category_name
             FROM products p
             LEFT JOIN categories c ON p.category_id=c.category_id
             ORDER BY p.product_id DESC"
        );

        response(true, "Products loaded.", $result->fetch_all(MYSQLI_ASSOC));
    }

    // ADD TO CART
    if ($action === "add_to_cart") {
        if (!loggedIn()) response(false, "Please login first.");

        $productId = (int) input("product_id");
        $quantity = max(1, (int) input("quantity", 1));
        $userId = $_SESSION["user_id"];

        $stmt = $conn->prepare("SELECT stock FROM products WHERE product_id=?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();

        if (!$product || $product["stock"] < $quantity) {
            response(false, "Product unavailable or insufficient stock.");
        }

        $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE user_id=?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $cart = $stmt->get_result()->fetch_assoc();

        if (!$cart) {
            $stmt = $conn->prepare("INSERT INTO cart (user_id) VALUES (?)");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $cartId = $conn->insert_id;
        } else {
            $cartId = $cart["cart_id"];
        }

        $stmt = $conn->prepare(
            "SELECT quantity FROM cart_items WHERE cart_id=? AND product_id=?"
        );
        $stmt->bind_param("ii", $cartId, $productId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();

        if ($existing) {
            $newQuantity = $existing["quantity"] + $quantity;

            if ($newQuantity > $product["stock"]) {
                response(false, "Not enough stock available.");
            }

            $stmt = $conn->prepare(
                "UPDATE cart_items SET quantity=? WHERE cart_id=? AND product_id=?"
            );
            $stmt->bind_param("iii", $newQuantity, $cartId, $productId);
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO cart_items (cart_id,product_id,quantity) VALUES (?,?,?)"
            );
            $stmt->bind_param("iii", $cartId, $productId, $quantity);
        }

        $stmt->execute();
        response(true, "Product added to cart.");
    }

    // VIEW CART
    if ($action === "cart") {
        if (!loggedIn()) response(false, "Please login first.");

        $userId = $_SESSION["user_id"];

        $stmt = $conn->prepare(
            "SELECT ci.product_id,ci.quantity,p.product_name,p.price,p.image,p.stock,
                    (ci.quantity*p.price) AS subtotal
             FROM cart c
             JOIN cart_items ci ON c.cart_id=ci.cart_id
             JOIN products p ON ci.product_id=p.product_id
             WHERE c.user_id=?"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $total = 0;

        foreach ($items as $item) {
            $total += (float)$item["subtotal"];
        }

        response(true, "Cart loaded.", [
            "items" => $items,
            "total" => $total
        ]);
    }

    // UPDATE CART QUANTITY
    if ($action === "update_cart") {
        if (!loggedIn()) response(false, "Please login first.");

        $userId = $_SESSION["user_id"];
        $productId = (int) input("product_id");
        $quantity = (int) input("quantity");

        $stmt = $conn->prepare(
            "SELECT c.cart_id,p.stock
             FROM cart c
             JOIN products p ON p.product_id=?
             WHERE c.user_id=?"
        );
        $stmt->bind_param("ii", $productId, $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row || $quantity < 1 || $quantity > $row["stock"]) {
            response(false, "Invalid quantity or insufficient stock.");
        }

        $stmt = $conn->prepare(
            "UPDATE cart_items SET quantity=? WHERE cart_id=? AND product_id=?"
        );
        $stmt->bind_param("iii", $quantity, $row["cart_id"], $productId);
        $stmt->execute();

        response(true, "Cart updated.");
    }

    // REMOVE FROM CART
    if ($action === "remove_cart") {
        if (!loggedIn()) response(false, "Please login first.");

        $userId = $_SESSION["user_id"];
        $productId = (int) input("product_id");

        $stmt = $conn->prepare(
            "DELETE ci FROM cart_items ci
             JOIN cart c ON ci.cart_id=c.cart_id
             WHERE c.user_id=? AND ci.product_id=?"
        );
        $stmt->bind_param("ii", $userId, $productId);
        $stmt->execute();

        response(true, "Product removed.");
    }

    // CHECKOUT
    if ($action === "checkout") {
        if (!loggedIn()) response(false, "Please login first.");

        $userId = $_SESSION["user_id"];
        $address = trim(input("shipping_address"));
        $method = input("payment_method", "COD");

        $allowedMethods = ["COD", "UPI", "Card", "Net Banking"];

        if (!$address || !in_array($method, $allowedMethods, true)) {
            response(false, "Enter a shipping address and valid payment method.");
        }

        $conn->begin_transaction();

        $stmt = $conn->prepare(
            "SELECT cart_id FROM cart WHERE user_id=?"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $cart = $stmt->get_result()->fetch_assoc();

        if (!$cart) {
            $conn->rollback();
            response(false, "Your cart is empty.");
        }

        $stmt = $conn->prepare(
            "SELECT ci.product_id,ci.quantity,p.price,p.stock
             FROM cart_items ci
             JOIN products p ON ci.product_id=p.product_id
             WHERE ci.cart_id=? FOR UPDATE"
        );
        $stmt->bind_param("i", $cart["cart_id"]);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        if (!$items) {
            $conn->rollback();
            response(false, "Your cart is empty.");
        }

        $total = 0;

        foreach ($items as $item) {
            if ($item["quantity"] > $item["stock"]) {
                $conn->rollback();
                response(false, "Insufficient stock for one or more products.");
            }
            $total += $item["price"] * $item["quantity"];
        }

        $stmt = $conn->prepare(
            "INSERT INTO `orders` (user_id,total_amount,shipping_address)
             VALUES (?,?,?)"
        );
        $stmt->bind_param("ids", $userId, $total, $address);
        $stmt->execute();
        $orderId = $conn->insert_id;

        $itemStmt = $conn->prepare(
            "INSERT INTO order_items (order_id,product_id,quantity,price)
             VALUES (?,?,?,?)"
        );

        $stockStmt = $conn->prepare(
            "UPDATE products SET stock=stock-? WHERE product_id=?"
        );

        foreach ($items as $item) {
            $itemStmt->bind_param(
                "iiid",
                $orderId,
                $item["product_id"],
                $item["quantity"],
                $item["price"]
            );
            $itemStmt->execute();

            $stockStmt->bind_param(
                "ii",
                $item["quantity"],
                $item["product_id"]
            );
            $stockStmt->execute();
        }

        $stmt = $conn->prepare(
            "INSERT INTO payments (order_id,payment_method,amount)
             VALUES (?,?,?)"
        );
        $stmt->bind_param("isd", $orderId, $method, $total);
        $stmt->execute();

        $stmt = $conn->prepare(
            "DELETE FROM cart_items WHERE cart_id=?"
        );
        $stmt->bind_param("i", $cart["cart_id"]);
        $stmt->execute();

        $conn->commit();
        response(true, "Order placed successfully! Order ID: " . $orderId);
    }

    // ADMIN: VIEW PRODUCTS
    if ($action === "admin_products") {
        adminOnly();

        $result = $conn->query(
            "SELECT p.*,c.category_name
             FROM products p
             LEFT JOIN categories c ON p.category_id=c.category_id
             ORDER BY p.product_id DESC"
        );

        response(true, "Products loaded.", $result->fetch_all(MYSQLI_ASSOC));
    }

    // ADMIN: ADD PRODUCT
    if ($action === "add_product") {
        adminOnly();

        $name = trim(input("product_name"));
        $category = (int) input("category_id");
        $description = trim(input("description"));
        $price = (float) input("price");
        $stock = (int) input("stock");
        $image = trim(input("image"));

        if (!$name || $category < 1 || $price < 0 || $stock < 0) {
            response(false, "Enter valid product details.");
        }

        $stmt = $conn->prepare(
            "INSERT INTO products
             (category_id,product_name,description,price,stock,image)
             VALUES (?,?,?,?,?,?)"
        );
        $stmt->bind_param(
            "issdis",
            $category,
            $name,
            $description,
            $price,
            $stock,
            $image
        );
        $stmt->execute();

        response(true, "Product added successfully.");
    }

    // ADMIN: DELETE PRODUCT
    if ($action === "delete_product") {
        adminOnly();

        $id = (int) input("product_id");

        $stmt = $conn->prepare(
            "DELETE FROM products WHERE product_id=?"
        );
        $stmt->bind_param("i", $id);

        if (!$stmt->execute() || $stmt->affected_rows === 0) {
            response(false, "Could not delete product. It may be used in an order or cart.");
        }

        response(true, "Product deleted.");
    }

    // ADMIN: VIEW ORDERS
    if ($action === "admin_orders") {
        adminOnly();

        $result = $conn->query(
            "SELECT o.order_id,o.order_date,o.total_amount,o.order_status,
                    o.shipping_address,u.name,u.email
             FROM `orders` o
             JOIN users u ON o.user_id=u.user_id
             ORDER BY o.order_id DESC"
        );

        response(true, "Orders loaded.", $result->fetch_all(MYSQLI_ASSOC));
    }

    // ADMIN: UPDATE ORDER STATUS
    if ($action === "update_order_status") {
        adminOnly();

        $id = (int) input("order_id");
        $status = input("order_status");

        $allowed = ["Pending","Confirmed","Shipped","Delivered","Cancelled"];

        if (!in_array($status, $allowed, true)) {
            response(false, "Invalid order status.");
        }

        $stmt = $conn->prepare(
            "UPDATE `orders` SET order_status=? WHERE order_id=?"
        );
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();

        response(true, "Order status updated.");
    }

    // ADMIN: VIEW CUSTOMERS
    if ($action === "admin_users") {
        adminOnly();

        $result = $conn->query(
            "SELECT user_id,name,email,phone,role,created_at
             FROM users ORDER BY user_id DESC"
        );

        response(true, "Customers loaded.", $result->fetch_all(MYSQLI_ASSOC));
    }

    // ADMIN: SALES STATISTICS
    if ($action === "admin_stats") {
        adminOnly();

        // Overall store statistics
        $statsResult = $conn->query("
            SELECT
                COALESCE(SUM(
                    CASE
                        WHEN order_status <> 'Cancelled'
                        THEN total_amount
                        ELSE 0
                    END
                ), 0) AS total_sales,
                COUNT(*) AS total_orders,
                SUM(CASE WHEN order_status = 'Pending' THEN 1 ELSE 0 END)
                    AS pending_orders
            FROM `orders`
        ");

        $stats = $statsResult->fetch_assoc();

        $productResult = $conn->query(
            "SELECT COUNT(*) AS total_products FROM products"
        );
        $stats["total_products"] =
            $productResult->fetch_assoc()["total_products"];

        $userResult = $conn->query(
            "SELECT COUNT(*) AS total_users FROM users WHERE role <> 'admin'"
        );
        $stats["total_users"] =
            $userResult->fetch_assoc()["total_users"];

        // Monthly sales for the last six months
        $monthlyResult = $conn->query("
            SELECT
                DATE_FORMAT(order_date, '%b %Y') AS month_name,
                COALESCE(SUM(
                    CASE
                        WHEN order_status <> 'Cancelled'
                        THEN total_amount
                        ELSE 0
                    END
                ), 0) AS sales
            FROM `orders`
            WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
            GROUP BY YEAR(order_date), MONTH(order_date), month_name
            ORDER BY YEAR(order_date), MONTH(order_date)
        ");

        $stats["monthly_sales"] =
            $monthlyResult->fetch_all(MYSQLI_ASSOC);

        response(true, "Dashboard statistics loaded.", $stats);
    }

    // CATEGORIES
    if ($action === "categories") {
        $result = $conn->query(
            "SELECT category_id,category_name FROM categories ORDER BY category_name"
        );

        response(true, "Categories loaded.", $result->fetch_all(MYSQLI_ASSOC));
    }

    response(false, "Invalid action.");

} catch (Throwable $e) {
    if ($conn->errno === 0) {
        // No database-level error to clear.
    }

    try {
        $conn->rollback();
    } catch (Throwable $ignored) {}

    response(false, "Server error: " . $e->getMessage());
}
?>
