
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: /login.html");
    exit;
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: /products.html");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | ShopEase</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 18px;
            margin: 25px 0;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
        }

        .stat-card p {
            color: #666;
            margin-bottom: 10px;
        }

        .stat-card h2 {
            margin: 0;
            color: #222;
        }

        .dashboard-section {
            margin: 35px 0;
        }

        .sales-row {
            display: grid;
            grid-template-columns: 100px 1fr 100px;
            gap: 12px;
            align-items: center;
            margin: 15px 0;
        }

        .sales-track {
            background: #eee;
            height: 14px;
            border-radius: 20px;
            overflow: hidden;
        }

        .sales-fill {
            background: #2878e8;
            height: 100%;
            border-radius: 20px;
        }

        .admin-table-wrap {
            overflow-x: auto;
            background: white;
            padding: 12px;
            border-radius: 10px;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        .admin-table th,
        .admin-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .admin-table th {
            background: #f5f5f5;
        }

        .admin-table button,
        .admin-table select {
            padding: 7px;
        }

        #admin-content {
            display: none;
        }

        .admin-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
    </style>
</head>
<body>

<header class="navbar">
    <div class="logo">ShopEase<span>.</span></div>
    <nav>
        <a href="index.html">Home</a>
        <a href="products.html">Products</a>
        <span id="user-info">Checking login...</span>
        <button id="logout-button" class="primary-btn"
                type="button" style="display:none;">Logout</button>
    </nav>
</header>

<main class="section" id="admin-content">

    <div class="admin-topbar">
        <div>
            <h2>Admin Dashboard</h2>
            <p class="section-description">
                Manage your ShopEase store.
            </p>
        </div>
        <button class="primary-btn" onclick="location.reload()">
            Refresh Dashboard
        </button>
    </div>

    <p id="admin-message">Loading dashboard...</p>

    <section class="dashboard-grid">
        <div class="stat-card">
            <p>Total Sales</p>
            <h2 id="stat-sales">₹0.00</h2>
        </div>

        <div class="stat-card">
            <p>Total Orders</p>
            <h2 id="stat-orders">0</h2>
        </div>

        <div class="stat-card">
            <p>Total Products</p>
            <h2 id="stat-products">0</h2>
        </div>

        <div class="stat-card">
            <p>Customers</p>
            <h2 id="stat-users">0</h2>
        </div>

        <div class="stat-card">
            <p>Pending Orders</p>
            <h2 id="stat-pending">0</h2>
        </div>
    </section>

    <section class="dashboard-section">
        <h2>Monthly Sales</h2>
        <div class="stat-card" id="monthly-sales">
            Loading sales data...
        </div>
    </section>

    <section class="dashboard-section">
        <div class="form-container">
            <h2>Add Product</h2>

            <form id="product-form">
                <label>Product Name</label>
                <input type="text" name="product_name" required>

                <label>Category</label>
                <select name="category_id" id="category_id" required>
                    <option value="">Loading categories...</option>
                </select>

                <label>Description</label>
                <textarea name="description"></textarea>

                <label>Price</label>
                <input type="number" name="price" min="0"
                       step="0.01" required>

                <label>Stock</label>
                <input type="number" name="stock" min="0" required>

                <label>Image URL</label>
                <input type="url" name="image">

                <button type="submit" class="primary-btn">
                    Add Product
                </button>
            </form>
        </div>
    </section>

    <section class="dashboard-section">
        <h2>Manage Products</h2>
        <div id="admin-products" class="product-grid">
            Loading products...
        </div>
    </section>

    <section class="dashboard-section">
        <h2>Manage Orders</h2>
        <div class="admin-table-wrap" id="admin-orders">
            Loading orders...
        </div>
    </section>

    <section class="dashboard-section">
        <h2>Customers</h2>
        <div class="admin-table-wrap" id="admin-users">
            Loading customers...
        </div>
    </section>

</main>

<footer class="footer">
    <h2>ShopEase.</h2>
    <p>Admin Dashboard</p>
</footer>

<script src="js/script.js"></script>
</body>
</html>
