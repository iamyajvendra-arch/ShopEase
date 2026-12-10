
document.addEventListener("DOMContentLoaded", function () {

    // REGISTER
    const registerForm = document.getElementById("register-form");

    if (registerForm) {
        registerForm.addEventListener("submit", async function (e) {
            e.preventDefault();

            const button = registerForm.querySelector('button[type="submit"]');
            if (button) button.disabled = true;

            const formData = new FormData(registerForm);
            formData.set("action", "register");

            try {
                const response = await fetch("/backend/api.php", {
                    method: "POST",
                    body: formData,
                    credentials: "same-origin"
                });

                const text = await response.text();
                const result = JSON.parse(text);

                if (result.success) {
                    alert("Registration successful! Please login.");
                    window.location.href = "/login.html";
                } else {
                    alert(result.message || "Registration failed.");
                }

            } catch (error) {
                console.error(error);
                alert("Registration server error. Check Console (F12).");
            } finally {
                if (button) button.disabled = false;
            }
        });
    }

    // LOGIN
    const loginForm = document.getElementById("login-form");

    if (loginForm) {
        loginForm.addEventListener("submit", async function (e) {
            e.preventDefault();

            const button = loginForm.querySelector('button[type="submit"]');
            if (button) button.disabled = true;

            const formData = new FormData(loginForm);
            formData.set("action", "login");

            try {
                const response = await fetch("https://shopsey.site.je/backend/api.php", {
                    method: "POST",
                    body: formData,
                    credentials: "same-origin"
                });

                const text = await response.text();
                const result = JSON.parse(text);

                if (result.success) {
                    alert("Login successful! Welcome to ShopEase.");

                    if (result.data.role === "admin") {
                        window.location.href = "https://shopsey.site.je/admin.php";
                    } else {
                    window.location.href = "https://shopsey.site.je/products.html";
                     }

                } else {
                    alert(result.message || "Invalid email or password.");
                }

            } catch (error) {
                console.error(error);
                alert("Login server error. Check Console (F12).");
            } finally {
                if (button) button.disabled = false;
            }
        });
    }

    // CHECK LOGGED-IN CUSTOMER
    const userInfo = document.getElementById("user-info");
    const welcomeMessage = document.getElementById("welcome-message");
    const logoutButton = document.getElementById("logout-button");
    const loginLink = document.getElementById("login-link");
    const registerLink = document.getElementById("register-link");

    async function loadUser() {
        try {
            const formData = new FormData();
            formData.append("action", "me");

            const response = await fetch("https://shopsey.site.je/backend/api.php", {
                method: "POST",
                body: formData,
                credentials: "same-origin"
            });

            const result = await response.json();

            if (result.success) {
                const name = result.data.name;

                if (userInfo) userInfo.textContent = "Hello, " + name;
                if (welcomeMessage) welcomeMessage.textContent =
                    "Welcome, " + name + "!";

                if (logoutButton) logoutButton.style.display = "inline-block";
                if (loginLink) loginLink.style.display = "none";
                if (registerLink) registerLink.style.display = "none";
            } else {
                if (userInfo) userInfo.textContent = "Guest";
            }

        } catch (error) {
            console.error("User loading error:", error);
        }
    }

    // LOGOUT
    if (logoutButton) {
        logoutButton.addEventListener("click", async function () {
            const formData = new FormData();
            formData.append("action", "logout");

            try {
                const response = await fetch("/backend/api.php", {
                    method: "POST",
                    body: formData,
                    credentials: "same-origin"
                });

                const result = await response.json();

                if (result.success) {
                    alert("Logged out successfully.");
                    window.location.href = "/index.html";
                } else {
                    alert(result.message || "Logout failed.");
                }
            } catch (error) {
                alert("Unable to logout. Please try again.");
            }
        });
    }

    loadUser();

    // LOAD PRODUCTS
    async function loadProducts() {
        const container = document.getElementById("products-list");
        if (!container) return;

        const formData = new FormData();
        formData.append("action", "products");

        try {
            const response = await fetch("/backend/api.php", {
                method: "POST",
                body: formData,
                credentials: "same-origin"
            });

            const result = await response.json();

            if (!result.success) {
                container.textContent = result.message || "Unable to load products.";
                return;
            }

            if (!result.data.length) {
                container.textContent = "No products available.";
                return;
            }

            container.innerHTML = result.data.map(product => {
                const image = product.image || "";
                const safeName = String(product.product_name || "")
                    .replace(/[&<>"']/g, c => ({
                        "&": "&amp;", "<": "&lt;", ">": "&gt;",
                        '"': "&quot;", "'": "&#39;"
                    })[c]);

                return `
                    <div class="product-card">
                        ${image ? `<img src="${image}" alt="${safeName}" style="width:100%;height:180px;object-fit:contain;">` : ""}
                        <h3>${safeName}</h3>
                        <p>${product.description || ""}</p>
                        <p><strong>₹${Number(product.price).toFixed(2)}</strong></p>
                        <p>Stock: ${Number(product.stock)}</p>
                        <button class="primary-btn add-cart"
                            data-id="${Number(product.product_id)}">
                            Add to Cart
                        </button>
                    </div>
                `;
            }).join("");

        } catch (error) {
            console.error("Products error:", error);
            container.textContent = "Unable to load products.";
        }
    }

    // ADD TO CART
    document.addEventListener("click", async function (e) {
        if (!e.target.classList.contains("add-cart")) return;

        const formData = new FormData();
        formData.append("action", "add_to_cart");
        formData.append("product_id", e.target.dataset.id);
        formData.append("quantity", "1");

        try {
            const response = await fetch("/backend/api.php", {
                method: "POST",
                body: formData,
                credentials: "same-origin"
            });

            const result = await response.json();

            if (result.success) {
                alert("Product added to cart!");
            } else {
                alert(result.message || "Unable to add product.");
            }

        } catch (error) {
            alert("Server connection failed.");
        }
    });

   
    loadProducts();

    // LOAD CART
    async function loadCart() {
        const cartContainer = document.getElementById("cart-items");
        const totalElement = document.getElementById("cart-total");

        if (!cartContainer) return;

        const formData = new FormData();
        formData.append("action", "cart");

        try {
            const response = await fetch("/backend/api.php", {
                method: "POST",
                body: formData,
                credentials: "same-origin"
            });

            const result = await response.json();

            if (!result.success) {
                cartContainer.innerHTML =
                    "<p>" + result.message + "</p>";
                return;
            }

            const items = result.data.items || [];

            if (items.length === 0) {
                cartContainer.innerHTML = "<p>Your cart is empty.</p>";
                totalElement.textContent = "₹0.00";
                return;
            }

            cartContainer.innerHTML = items.map(item => `
                <div class="product-card">
                    <h3>${String(item.product_name).replace(/[&<>"']/g, c => ({
                        "&":"&amp;","<":"&lt;",">":"&gt;",
                        '"':"&quot;","'":"&#39;"
                    })[c])}</h3>

                    <p>Price: ₹${Number(item.price).toFixed(2)}</p>

                    <p>Quantity: ${Number(item.quantity)}</p>

                    <p>Subtotal: ₹${Number(item.subtotal).toFixed(2)}</p>

                    <button class="primary-btn remove-cart"
                        data-id="${Number(item.product_id)}">
                        Remove
                    </button>
                </div>
            `).join("");

            totalElement.textContent =
                "₹" + Number(result.data.total).toFixed(2);

        } catch (error) {
            console.error("Cart error:", error);
            cartContainer.innerHTML =
                "<p>Unable to load cart. Please try again.</p>";
        }
    }

    // REMOVE CART ITEM
    document.addEventListener("click", async function(e) {

        if (!e.target.classList.contains("remove-cart")) return;

        const formData = new FormData();
        formData.append("action", "remove_cart");
        formData.append("product_id", e.target.dataset.id);

        try {
            const response = await fetch("/backend/api.php", {
                method: "POST",
                body: formData,
                credentials: "same-origin"
            });

            const result = await response.json();

            if (result.success) {
                alert("Product removed from cart.");
                loadCart();
            } else {
                alert(result.message || "Unable to remove product.");
            }

        } catch(error) {
            alert("Server connection failed.");
        }
    });

    // CHECKOUT
    const checkoutForm = document.getElementById("checkout-form");

    if (checkoutForm) {
        checkoutForm.addEventListener("submit", async function(e) {
            e.preventDefault();

            const formData = new FormData(checkoutForm);
            formData.set("action", "checkout");

            try {
                const response = await fetch("/backend/api.php", {
                    method: "POST",
                    body: formData,
                    credentials: "same-origin"
                });

                const result = await response.json();

                if (result.success) {
                    alert(result.message);
                    checkoutForm.reset();
                    loadCart();
                } else {
                    alert(result.message || "Checkout failed.");
                }

            } catch(error) {
                console.error(error);
                alert("Unable to place order.");
            }
        });
    }

    loadCart();

    // ==========================================
    // SECURE ADMIN DASHBOARD
    // ==========================================

    const adminContent = document.getElementById("admin-content");

    if (adminContent) {

        const adminMessage = document.getElementById("admin-message");

        function escapeHTML(value) {
            return String(value ?? "").replace(/[&<>"']/g, c => ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;"
            })[c]);
        }

        async function adminRequest(action, values = {}) {
            const formData = new FormData();
            formData.append("action", action);

            Object.entries(values).forEach(([key, value]) => {
                formData.append(key, value);
            });

            const response = await fetch("/backend/api.php", {
                method: "POST",
                body: formData,
                credentials: "same-origin"
            });

            return await response.json();
        }

        // Check login and admin role before showing dashboard
        async function protectAdminPage() {
            try {
                const result = await adminRequest("me");

                if (!result.success) {
                    window.location.replace("/login.html");
                    return;
                }

                if (result.data.role !== "admin") {
                    alert("Access denied. Admin account required.");
                    window.location.replace("/products.html");
                    return;
                }

                adminContent.style.display = "block";

                const userInfo = document.getElementById("user-info");
                if (userInfo) {
                    userInfo.textContent =
                        "Admin: " + result.data.name;
                }

                if (adminMessage) {
                    adminMessage.textContent = "Welcome to your admin panel.";
                }

                loadAdminStats();
                loadAdminCategories();
                loadAdminProducts();
                loadAdminOrders();
                loadAdminUsers();

            } catch (error) {
                console.error(error);
                window.location.replace("/login.html");
            }
        }

        // LOAD DASHBOARD STATISTICS
        async function loadAdminStats() {
            try {
                const result = await adminRequest("admin_stats");

                if (!result.success) {
                    throw new Error(result.message);
                }

                const stats = result.data;

                document.getElementById("stat-sales").textContent =
                    "₹" + Number(stats.total_sales).toLocaleString("en-IN", {
                        minimumFractionDigits: 2
                    });

                document.getElementById("stat-orders").textContent =
                    stats.total_orders;

                document.getElementById("stat-products").textContent =
                    stats.total_products;

                document.getElementById("stat-users").textContent =
                    stats.total_users;

                document.getElementById("stat-pending").textContent =
                    stats.pending_orders;

                const salesContainer =
                    document.getElementById("monthly-sales");

                const months = stats.monthly_sales || [];

                if (months.length === 0) {
                    salesContainer.textContent =
                        "No sales data available yet.";
                    return;
                }

                const maxSales = Math.max(
                    ...months.map(m => Number(m.sales)),
                    1
                );

                salesContainer.innerHTML = months.map(month => {
                    const sales = Number(month.sales);
                    const width = (sales / maxSales) * 100;

                    return `
                        <div class="sales-row">
                            <strong>${escapeHTML(month.month_name)}</strong>
                            <div class="sales-track">
                                <div class="sales-fill"
                                     style="width:${width}%"></div>
                            </div>
                            <span>₹${sales.toLocaleString("en-IN")}</span>
                        </div>
                    `;
                }).join("");

            } catch (error) {
                console.error("Statistics error:", error);
                document.getElementById("monthly-sales").textContent =
                    "Unable to load sales statistics: " + error.message;
            }
        }

        // LOAD CATEGORIES
        async function loadAdminCategories() {
            try {
                const result = await adminRequest("categories");
                const select = document.getElementById("category_id");

                if (!result.success) {
                    select.innerHTML =
                        '<option value="">Unable to load categories</option>';
                    return;
                }

                select.innerHTML = '<option value="">Select category</option>' +
                    result.data.map(category => `
                        <option value="${Number(category.category_id)}">
                            ${escapeHTML(category.category_name)}
                        </option>
                    `).join("");

            } catch (error) {
                console.error(error);
            }
        }

        // ADD PRODUCT
        const productForm = document.getElementById("product-form");

        if (productForm) {
            productForm.addEventListener("submit", async function(e) {
                e.preventDefault();

                const formData = new FormData(productForm);
                const values = {};

                formData.forEach((value, key) => {
                    values[key] = value;
                });

                try {
                    const result = await adminRequest("add_product", values);

                    alert(result.message);

                    if (result.success) {
                        productForm.reset();
                        loadAdminProducts();
                        loadAdminStats();
                    }

                } catch (error) {
                    alert("Unable to add product.");
                    console.error(error);
                }
            });
        }

        // LOAD PRODUCTS
        async function loadAdminProducts() {
            const container = document.getElementById("admin-products");

            try {
                const result = await adminRequest("admin_products");

                if (!result.success) {
                    container.textContent = result.message;
                    return;
                }

                if (!result.data.length) {
                    container.textContent = "No products found.";
                    return;
                }

                container.innerHTML = result.data.map(product => `
                    <div class="product-card">
                        ${product.image
                            ? `<img src="${escapeHTML(product.image)}"
                                alt="${escapeHTML(product.product_name)}"
                                style="width:100%;height:150px;object-fit:contain;">`
                            : ""
                        }
                        <h3>${escapeHTML(product.product_name)}</h3>
                        <p>${escapeHTML(product.category_name || "Uncategorized")}</p>
                        <p>Price: ₹${Number(product.price).toFixed(2)}</p>
                        <p>Stock: ${Number(product.stock)}</p>
                        <button class="primary-btn delete-product"
                            data-id="${Number(product.product_id)}">
                            Delete Product
                        </button>
                    </div>
                `).join("");

            } catch (error) {
                console.error(error);
                container.textContent = "Unable to load products.";
            }
        }

        // DELETE PRODUCT
        document.addEventListener("click", async function(e) {
            if (!e.target.classList.contains("delete-product")) return;

            if (!confirm("Are you sure you want to delete this product?")) {
                return;
            }

            try {
                const result = await adminRequest("delete_product", {
                    product_id: e.target.dataset.id
                });

                alert(result.message);

                if (result.success) {
                    loadAdminProducts();
                    loadAdminStats();
                }

            } catch (error) {
                alert("Unable to delete product.");
            }
        });

        // LOAD ORDERS
        async function loadAdminOrders() {
            const container = document.getElementById("admin-orders");

            try {
                const result = await adminRequest("admin_orders");

                if (!result.success) {
                    container.textContent = result.message;
                    return;
                }

                if (!result.data.length) {
                    container.textContent = "No orders placed yet.";
                    return;
                }

                container.innerHTML = `
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Update</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${result.data.map(order => `
                                <tr>
                                    <td>#${Number(order.order_id)}</td>
                                    <td>${escapeHTML(order.name)}
                                        <br>${escapeHTML(order.email)}</td>
                                    <td>₹${Number(order.total_amount).toFixed(2)}</td>
                                    <td>${escapeHTML(order.order_date)}</td>
                                    <td>${escapeHTML(order.order_status)}</td>
                                    <td>
                                        <select class="order-status"
                                            data-id="${Number(order.order_id)}">
                                            ${["Pending","Confirmed","Shipped","Delivered","Cancelled"]
                                                .map(status => `
                                                    <option value="${status}"
                                                        ${status === order.order_status ? "selected" : ""}>
                                                        ${status}
                                                    </option>
                                                `).join("")}
                                        </select>
                                        <button class="primary-btn update-order"
                                            data-id="${Number(order.order_id)}">
                                            Save
                                        </button>
                                    </td>
                                </tr>
                            `).join("")}
                        </tbody>
                    </table>
                `;

            } catch (error) {
                console.error(error);
                container.textContent = "Unable to load orders.";
            }
        }

        // UPDATE ORDER STATUS
        document.addEventListener("click", async function(e) {
            if (!e.target.classList.contains("update-order")) return;

            const id = e.target.dataset.id;
            const select = document.querySelector(
                `.order-status[data-id="${id}"]`
            );

            try {
                const result = await adminRequest("update_order_status", {
                    order_id: id,
                    order_status: select.value
                });

                alert(result.message);

                if (result.success) {
                    loadAdminOrders();
                    loadAdminStats();
                }

            } catch (error) {
                alert("Unable to update order.");
            }
        });

        // LOAD CUSTOMERS
        async function loadAdminUsers() {
            const container = document.getElementById("admin-users");

            try {
                const result = await adminRequest("admin_users");

                if (!result.success) {
                    container.textContent = result.message;
                    return;
                }

                if (!result.data.length) {
                    container.textContent = "No customers registered yet.";
                    return;
                }

                container.innerHTML = `
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${result.data.map(user => `
                                <tr>
                                    <td>${Number(user.user_id)}</td>
                                    <td>${escapeHTML(user.name)}</td>
                                    <td>${escapeHTML(user.email)}</td>
                                    <td>${escapeHTML(user.phone || "-")}</td>
                                    <td>${escapeHTML(user.created_at || "-")}</td>
                                </tr>
                            `).join("")}
                        </tbody>
                    </table>
                `;

            } catch (error) {
                console.error(error);
                container.textContent = "Unable to load customers.";
            }
        }

        protectAdminPage();
    }

});
