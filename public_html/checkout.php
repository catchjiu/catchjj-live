<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the session middleware for standardized session management
require_once "session_middleware.php";

// Include the database config
require_once "db_config.php";

// Check database connection
if (!$link) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Require user to be logged in
requireLogin();

// Get current user information
$user_id = getCurrentUserId();
$message = '';
$error = '';

// Get user information
$user_sql = "SELECT * FROM users WHERE id = ?";
$user_stmt = mysqli_prepare($link, $user_sql);
if (!$user_stmt) {
    die("Error preparing user query: " . mysqli_error($link));
}
mysqli_stmt_bind_param($user_stmt, "i", $user_id);
if (!mysqli_stmt_execute($user_stmt)) {
    die("Error executing user query: " . mysqli_stmt_error($user_stmt));
}
$user_result = mysqli_stmt_get_result($user_stmt);
$user = mysqli_fetch_assoc($user_result);
if (!$user) {
    die("User not found");
}
mysqli_stmt_close($user_stmt);

// Get cart items
$cart_sql = "SELECT sc.*, p.name, p.name_zh, p.price, p.sku, p.stock_quantity, p.is_active
             FROM shopping_cart sc
             JOIN products p ON sc.product_id = p.id
             WHERE sc.user_id = ? AND p.is_active = 1
             ORDER BY sc.created_at DESC";
$cart_stmt = mysqli_prepare($link, $cart_sql);
if (!$cart_stmt) {
    die("Error preparing cart query: " . mysqli_error($link));
}
mysqli_stmt_bind_param($cart_stmt, "i", $user_id);
if (!mysqli_stmt_execute($cart_stmt)) {
    die("Error executing cart query: " . mysqli_stmt_error($cart_stmt));
}
$cart_result = mysqli_stmt_get_result($cart_stmt);
$cart_items = mysqli_fetch_all($cart_result, MYSQLI_ASSOC);
mysqli_stmt_close($cart_stmt);

// Redirect if cart is empty
if (empty($cart_items)) {
    header('Location: cart.php');
    exit();
}

// Get store settings
$settings_sql = "SELECT setting_key, setting_value FROM store_settings";
$settings_result = mysqli_query($link, $settings_sql);
if (!$settings_result) {
    die("Error getting settings: " . mysqli_error($link));
}
$settings = [];
while ($row = mysqli_fetch_assoc($settings_result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Calculate totals
$subtotal = 0;
$total_items = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $total_items += $item['quantity'];
}

$shipping_cost = floatval($settings['shipping_cost'] ?? 100);
$free_shipping_threshold = floatval($settings['free_shipping_threshold'] ?? 1000);

$tax_amount = 0; // No tax
$shipping_amount = $subtotal >= $free_shipping_threshold ? 0 : $shipping_cost;
$total = $subtotal + $shipping_amount;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $shipping_name = mysqli_real_escape_string($link, $_POST['shipping_name']);
    $shipping_phone = mysqli_real_escape_string($link, $_POST['shipping_phone']);
    $shipping_address = mysqli_real_escape_string($link, $_POST['shipping_address']);
    $shipping_city = mysqli_real_escape_string($link, $_POST['shipping_city']);
    $shipping_postal_code = mysqli_real_escape_string($link, $_POST['shipping_postal_code']);
    $shipping_country = mysqli_real_escape_string($link, $_POST['shipping_country']);
    $billing_name = mysqli_real_escape_string($link, $_POST['billing_name']);
    $billing_phone = mysqli_real_escape_string($link, $_POST['billing_phone']);
    $billing_address = mysqli_real_escape_string($link, $_POST['billing_address']);
    $billing_city = mysqli_real_escape_string($link, $_POST['billing_city']);
    $billing_postal_code = mysqli_real_escape_string($link, $_POST['billing_postal_code']);
    $billing_country = mysqli_real_escape_string($link, $_POST['billing_country']);
    $payment_method = mysqli_real_escape_string($link, $_POST['payment_method']);
    $notes = mysqli_real_escape_string($link, $_POST['notes']);
    
    // Generate order number
    $order_number = 'ORD-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Start transaction
    mysqli_begin_transaction($link);
    
    try {
        // Create order
        $order_sql = "INSERT INTO orders (order_number, user_id, status, payment_status, payment_method, subtotal, tax_amount, shipping_amount, total_amount, currency, shipping_name, shipping_phone, shipping_address, shipping_city, shipping_postal_code, shipping_country, billing_name, billing_phone, billing_address, billing_city, billing_postal_code, billing_country, notes) VALUES (?, ?, 'pending', 'pending', ?, ?, ?, ?, ?, 'TWD', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $order_stmt = mysqli_prepare($link, $order_sql);
        mysqli_stmt_bind_param($order_stmt, "sisddddsssssssssssssss", $order_number, $user_id, $payment_method, $subtotal, $tax_amount, $shipping_amount, $total, $shipping_name, $shipping_phone, $shipping_address, $shipping_city, $shipping_postal_code, $shipping_country, $billing_name, $billing_phone, $billing_address, $billing_city, $billing_postal_code, $billing_country, $notes);
        
        if (!mysqli_stmt_execute($order_stmt)) {
            throw new Exception('Error creating order: ' . mysqli_error($link));
        }
        
        $order_id = mysqli_insert_id($link);
        mysqli_stmt_close($order_stmt);
        
        // Create order items and update stock
        foreach ($cart_items as $item) {
            // Insert order item
            $item_sql = "INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $item_stmt = mysqli_prepare($link, $item_sql);
            $item_total = $item['price'] * $item['quantity'];
            mysqli_stmt_bind_param($item_stmt, "iissidd", $order_id, $item['product_id'], $item['name'], $item['sku'], $item['quantity'], $item['price'], $item_total);
            
            if (!mysqli_stmt_execute($item_stmt)) {
                throw new Exception('Error creating order item: ' . mysqli_error($link));
            }
            mysqli_stmt_close($item_stmt);
            
            // Update product stock
            $update_stock_sql = "UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?";
            $update_stock_stmt = mysqli_prepare($link, $update_stock_sql);
            mysqli_stmt_bind_param($update_stock_stmt, "ii", $item['quantity'], $item['product_id']);
            
            if (!mysqli_stmt_execute($update_stock_stmt)) {
                throw new Exception('Error updating stock: ' . mysqli_error($link));
            }
            mysqli_stmt_close($update_stock_stmt);
        }
        
        // Clear shopping cart
        $clear_cart_sql = "DELETE FROM shopping_cart WHERE user_id = ?";
        $clear_cart_stmt = mysqli_prepare($link, $clear_cart_sql);
        mysqli_stmt_bind_param($clear_cart_stmt, "i", $user_id);
        
        if (!mysqli_stmt_execute($clear_cart_stmt)) {
            throw new Exception('Error clearing cart: ' . mysqli_error($link));
        }
        mysqli_stmt_close($clear_cart_stmt);
        
        // Commit transaction
        mysqli_commit($link);
        
        // Redirect to order confirmation
        header('Location: order_confirmation.php?order_id=' . $order_id);
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction
        mysqli_rollback($link);
        $error = 'Error processing order: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo $settings['store_name'] ?? 'Catch Jiu Jitsu Store'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .checkout-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .order-summary {
            background: white;
            border-radius: 10px;
            padding: 20px;
            position: sticky;
            top: 20px;
        }
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5em;
        }
        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="store.php">
                <i class="fas fa-store"></i> <?php echo $settings['store_name'] ?? 'Catch Jiu Jitsu Store'; ?>
            </a>
            
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="cart.php">
                    <i class="fas fa-arrow-left"></i> Back to Cart
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="row">
            <div class="col-12">
                <h2><i class="fas fa-credit-card"></i> Checkout</h2>
                <hr>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Shipping Information -->
                    <div class="checkout-section">
                        <h4><i class="fas fa-shipping-fast"></i> Shipping Information</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="shipping_name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="shipping_name" name="shipping_name" 
                                           value="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="shipping_phone" class="form-label">Phone Number *</label>
                                    <input type="tel" class="form-control" id="shipping_phone" name="shipping_phone" 
                                           value="<?php echo htmlspecialchars($user['phone_number']); ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="shipping_address" class="form-label">Address *</label>
                            <textarea class="form-control" id="shipping_address" name="shipping_address" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="shipping_city" class="form-label">City *</label>
                                    <input type="text" class="form-control" id="shipping_city" name="shipping_city" 
                                           value="Kaohsiung" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="shipping_postal_code" class="form-label">Postal Code *</label>
                                    <input type="text" class="form-control" id="shipping_postal_code" name="shipping_postal_code" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="shipping_country" class="form-label">Country *</label>
                                    <input type="text" class="form-control" id="shipping_country" name="shipping_country" 
                                           value="Taiwan" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Billing Information -->
                    <div class="checkout-section">
                        <h4><i class="fas fa-file-invoice"></i> Billing Information</h4>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="same_as_shipping" onchange="toggleBilling()">
                            <label class="form-check-label" for="same_as_shipping">
                                Same as shipping address
                            </label>
                        </div>
                        <div id="billing_fields">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="billing_name" class="form-label">Full Name *</label>
                                        <input type="text" class="form-control" id="billing_name" name="billing_name" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="billing_phone" class="form-label">Phone Number *</label>
                                        <input type="tel" class="form-control" id="billing_phone" name="billing_phone" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="billing_address" class="form-label">Address *</label>
                                <textarea class="form-control" id="billing_address" name="billing_address" rows="3" required></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="billing_city" class="form-label">City *</label>
                                        <input type="text" class="form-control" id="billing_city" name="billing_city" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="billing_postal_code" class="form-label">Postal Code *</label>
                                        <input type="text" class="form-control" id="billing_postal_code" name="billing_postal_code" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="billing_country" class="form-label">Country *</label>
                                        <input type="text" class="form-control" id="billing_country" name="billing_country" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="checkout-section">
                        <h4><i class="fas fa-credit-card"></i> Payment Method</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="bank_transfer" value="bank_transfer" checked>
                                    <label class="form-check-label" for="bank_transfer">
                                        <i class="fas fa-university"></i> Bank Transfer
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="cash_on_delivery" value="cash_on_delivery">
                                    <label class="form-check-label" for="cash_on_delivery">
                                        <i class="fas fa-money-bill-wave"></i> Cash on Delivery
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="line_pay" value="line_pay">
                                    <label class="form-check-label" for="line_pay">
                                        <i class="fab fa-line"></i> LINE Pay
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Notes -->
                    <div class="checkout-section">
                        <h4><i class="fas fa-sticky-note"></i> Order Notes</h4>
                        <div class="mb-3">
                            <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Any special instructions for your order..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="order-summary">
                        <h5>Order Summary</h5>
                        <hr>
                        
                        <?php foreach ($cart_items as $item): ?>
                            <div class="d-flex align-items-center mb-3">
                                <img src="uploads/products/<?php echo $item['sku']; ?>.jpg" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                     class="product-image me-3"
                                     onerror="this.src='logo.png'">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <small class="text-muted">Qty: <?php echo $item['quantity']; ?></small>
                                </div>
                                <div class="text-end">
                                    <strong>NT$ <?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <hr>
                        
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
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between mb-4">
                            <strong>Total:</strong>
                            <strong>NT$ <?php echo number_format($total, 2); ?></strong>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 btn-lg">
                            <i class="fas fa-lock"></i> Place Order
                        </button>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt"></i> Your payment information is secure and encrypted
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleBilling() {
            const checkbox = document.getElementById('same_as_shipping');
            const billingFields = document.getElementById('billing_fields');
            const billingInputs = billingFields.querySelectorAll('input, textarea');
            
            if (checkbox.checked) {
                billingFields.style.display = 'none';
                billingInputs.forEach(input => input.required = false);
            } else {
                billingFields.style.display = 'block';
                billingInputs.forEach(input => input.required = true);
            }
        }
        
        // Initialize billing fields as hidden
        document.addEventListener('DOMContentLoaded', function() {
            toggleBilling();
        });
    </script>
</body>
</html>
