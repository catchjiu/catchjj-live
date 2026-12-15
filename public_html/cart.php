<?php
require_once "db_config.php";
session_start();

// Check if user is logged in
if (!isset($_SESSION['id'])) {
    header('Location: /login.php');
    exit();
}

$user_id = $_SESSION['id'];
$message = '';
$error = '';

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_quantity':
                $product_id = intval($_POST['product_id']);
                $quantity = intval($_POST['quantity']);
                
                if ($quantity <= 0) {
                    // Remove item from cart
                    $sql = "DELETE FROM shopping_cart WHERE user_id = ? AND product_id = ?";
                    $stmt = mysqli_prepare($link, $sql);
                    mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                } else {
                    // Update quantity
                    $sql = "UPDATE shopping_cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
                    $stmt = mysqli_prepare($link, $sql);
                    mysqli_stmt_bind_param($stmt, "iii", $quantity, $user_id, $product_id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
                break;

            case 'remove_item':
                $product_id = intval($_POST['product_id']);
                $sql = "DELETE FROM shopping_cart WHERE user_id = ? AND product_id = ?";
                $stmt = mysqli_prepare($link, $sql);
                mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                break;

            case 'clear_cart':
                $sql = "DELETE FROM shopping_cart WHERE user_id = ?";
                $stmt = mysqli_prepare($link, $sql);
                mysqli_stmt_bind_param($stmt, "i", $user_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                break;
        }
    }
}

// Get cart items
$cart_sql = "SELECT sc.*, p.name, p.name_zh, p.price, p.sku, p.stock_quantity, p.is_active, p.is_featured
             FROM shopping_cart sc
             JOIN products p ON sc.product_id = p.id
             WHERE sc.user_id = ? AND p.is_active = 1
             ORDER BY sc.created_at DESC";
$cart_stmt = mysqli_prepare($link, $cart_sql);
mysqli_stmt_bind_param($cart_stmt, "i", $user_id);
mysqli_stmt_execute($cart_stmt);
$cart_result = mysqli_stmt_get_result($cart_stmt);
$cart_items = mysqli_fetch_all($cart_result, MYSQLI_ASSOC);
mysqli_stmt_close($cart_stmt);

// Calculate totals
$subtotal = 0;
$total_items = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $total_items += $item['quantity'];
}

// Get store settings
$settings_sql = "SELECT setting_key, setting_value FROM store_settings";
$settings_result = mysqli_query($link, $settings_sql);
$settings = [];
while ($row = mysqli_fetch_assoc($settings_result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$shipping_cost = floatval($settings['shipping_cost']);
$free_shipping_threshold = floatval($settings['free_shipping_threshold']);

$tax_amount = 0; // No tax
$shipping_amount = $subtotal >= $free_shipping_threshold ? 0 : $shipping_cost;
$total = $subtotal + $shipping_amount;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/google_analytics.php'; ?>
    <title>Shopping Cart - <?php echo $settings['store_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }
        .quantity-input {
            width: 70px;
        }
        .cart-empty {
            text-align: center;
            padding: 60px 20px;
        }
        .cart-empty i {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 20px;
        }
        .summary-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        .checkout-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 30px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5em;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="store.php">
                <i class="fas fa-store"></i> <?php echo $settings['store_name']; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="store.php">All Products</a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="store.php">
                            <i class="fas fa-arrow-left"></i> Continue Shopping
                        </a>
                    </li>
                    <?php if (isset($_SESSION['id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['first_name']); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="orders.php">My Orders</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="row">
            <div class="col-12">
                <h2><i class="fas fa-shopping-cart"></i> Shopping Cart</h2>
                <hr>
            </div>
        </div>

        <?php if (empty($cart_items)): ?>
            <div class="cart-empty">
                <i class="fas fa-shopping-cart"></i>
                <h3>Your cart is empty</h3>
                <p class="text-muted">Looks like you haven't added any items to your cart yet.</p>
                <a href="store.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-shopping-bag"></i> Start Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Cart Items (<?php echo $total_items; ?>)</h5>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="clear_cart">
                                <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to clear your cart?')">
                                    <i class="fas fa-trash"></i> Clear Cart
                                </button>
                            </form>
                        </div>
                        <div class="card-body p-0">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="row align-items-center p-3 border-bottom">
                                    <div class="col-md-2">
                                        <img src="uploads/products/<?php echo $item['sku']; ?>.jpg" 
                                             alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                             class="product-image"
                                             onerror="this.src='logo.png'">
                                    </div>
                                    <div class="col-md-4">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars($item['name_zh']); ?></small>
                                        <br><small class="text-muted">SKU: <?php echo htmlspecialchars($item['sku']); ?></small>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="input-group">
                                            <button class="btn btn-outline-secondary btn-sm" type="button" onclick="updateQuantity(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] - 1; ?>)">-</button>
                                            <input type="number" class="form-control form-control-sm text-center quantity-input" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="1" max="<?php echo $item['stock_quantity']; ?>"
                                                   onchange="updateQuantity(<?php echo $item['product_id']; ?>, this.value)">
                                            <button class="btn btn-outline-secondary btn-sm" type="button" onclick="updateQuantity(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] + 1; ?>)">+</button>
                                        </div>
                                        <small class="text-muted">Max: <?php echo $item['stock_quantity']; ?></small>
                                    </div>
                                    <div class="col-md-2">
                                        <strong>NT$ <?php echo number_format($item['price'], 2); ?></strong>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="d-flex flex-column">
                                            <strong>NT$ <?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                                            <button class="btn btn-outline-danger btn-sm mt-1" onclick="removeItem(<?php echo $item['product_id']; ?>)">
                                                <i class="fas fa-trash"></i> Remove
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="summary-card">
                        <h5 class="mb-3">Order Summary</h5>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal (<?php echo $total_items; ?> items):</span>
                            <span>NT$ <?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping:</span>
                            <span>
                                <?php if ($shipping_amount == 0): ?>
                                    <span class="text-success">FREE</span>
                                <?php else: ?>
                                    NT$ <?php echo number_format($shipping_amount, 2); ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <?php if ($shipping_amount > 0): ?>
                            <div class="alert alert-info py-2 mb-3">
                                <small>
                                    <i class="fas fa-info-circle"></i> 
                                    Add NT$ <?php echo number_format($free_shipping_threshold - $subtotal, 2); ?> more for free shipping!
                                </small>
                            </div>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total:</strong>
                            <strong>NT$ <?php echo number_format($total, 2); ?></strong>
                        </div>
                        
                        <a href="checkout.php" class="btn checkout-btn w-100 text-white">
                            <i class="fas fa-credit-card"></i> Proceed to Checkout
                        </a>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                <i class="fas fa-lock"></i> Secure checkout with SSL encryption
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateQuantity(productId, quantity) {
            if (quantity < 0) return;
            
            const formData = new FormData();
            formData.append('action', 'update_quantity');
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            
            fetch('cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(() => {
                location.reload();
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating quantity');
            });
        }
        
        function removeItem(productId) {
            if (confirm('Are you sure you want to remove this item from your cart?')) {
                const formData = new FormData();
                formData.append('action', 'remove_item');
                formData.append('product_id', productId);
                
                fetch('cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(() => {
                    location.reload();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error removing item');
                });
            }
        }
    </script>
</body>
</html>
