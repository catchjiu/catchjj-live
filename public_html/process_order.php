<?php
// Process order submission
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

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $shipping_name = mysqli_real_escape_string($link, $_POST['shipping_name']);
    $shipping_phone = mysqli_real_escape_string($link, $_POST['shipping_phone']);
    $shipping_address = mysqli_real_escape_string($link, $_POST['shipping_address']);
    $payment_method = mysqli_real_escape_string($link, $_POST['payment_method']);
    
    // Get cart items
    $cart_sql = "SELECT sc.*, p.name, p.price, p.sku FROM shopping_cart sc
                 JOIN products p ON sc.product_id = p.id
                 WHERE sc.user_id = ? AND p.is_active = 1";
    $cart_stmt = mysqli_prepare($link, $cart_sql);
    mysqli_stmt_bind_param($cart_stmt, "i", $user_id);
    mysqli_stmt_execute($cart_stmt);
    $cart_result = mysqli_stmt_get_result($cart_stmt);
    $cart_items = mysqli_fetch_all($cart_result, MYSQLI_ASSOC);
    mysqli_stmt_close($cart_stmt);
    
    if (empty($cart_items)) {
        $error = "Cart is empty";
    } else {
        // Calculate totals
        $subtotal = 0;
        foreach ($cart_items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        
        $shipping_amount = $subtotal >= 1000 ? 0 : 100;
        $total = $subtotal + $shipping_amount;
        
        // Generate order number
        $order_number = 'ORD-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Start transaction
        mysqli_begin_transaction($link);
        
        try {
            // Create order
            $order_sql = "INSERT INTO orders (
                order_number, user_id, status, payment_status, payment_method, 
                subtotal, tax_amount, shipping_amount, total_amount, currency, 
                shipping_name, shipping_phone, shipping_address, shipping_city, 
                shipping_postal_code, shipping_country, billing_name, billing_phone, 
                billing_address, billing_city, billing_postal_code, billing_country, notes
            ) VALUES (?, ?, 'pending', 'pending', ?, ?, ?, ?, ?, 'TWD', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $order_stmt = mysqli_prepare($link, $order_sql);
            if (!$order_stmt) {
                throw new Exception('Error preparing order: ' . mysqli_error($link));
            }
            
            // Set default values for missing fields
            $shipping_city = 'Taipei';
            $shipping_postal_code = '100';
            $shipping_country = 'Taiwan';
            $billing_name = $shipping_name;
            $billing_phone = $shipping_phone;
            $billing_address = $shipping_address;
            $billing_city = $shipping_city;
            $billing_postal_code = $shipping_postal_code;
            $billing_country = $shipping_country;
            $notes = '';
            $tax_amount = 0;
            
            $result = mysqli_stmt_bind_param($order_stmt, "sisddddsssssssssssssss", 
                $order_number, $user_id, $payment_method, $subtotal, $tax_amount, 
                $shipping_amount, $total, $shipping_name, $shipping_phone, 
                $shipping_address, $shipping_city, $shipping_postal_code, 
                $shipping_country, $billing_name, $billing_phone, $billing_address, 
                $billing_city, $billing_postal_code, $billing_country, $notes);
            
            if (!$result) {
                throw new Exception('Error binding parameters: ' . mysqli_stmt_error($order_stmt));
            }
            
            if (!mysqli_stmt_execute($order_stmt)) {
                throw new Exception('Error creating order: ' . mysqli_stmt_error($order_stmt));
            }
            
            $order_id = mysqli_insert_id($link);
            mysqli_stmt_close($order_stmt);
            
            // Add order items
            foreach ($cart_items as $item) {
                $item_total = $item['price'] * $item['quantity'];
                $item_sql = "INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $item_stmt = mysqli_prepare($link, $item_sql);
                mysqli_stmt_bind_param($item_stmt, "iissddd", $order_id, $item['product_id'], $item['name'], $item['sku'], $item['quantity'], $item['price'], $item_total);
                mysqli_stmt_execute($item_stmt);
                mysqli_stmt_close($item_stmt);
            }
            
            // Clear shopping cart
            $clear_cart_sql = "DELETE FROM shopping_cart WHERE user_id = ?";
            $clear_cart_stmt = mysqli_prepare($link, $clear_cart_sql);
            mysqli_stmt_bind_param($clear_cart_stmt, "i", $user_id);
            mysqli_stmt_execute($clear_cart_stmt);
            mysqli_stmt_close($clear_cart_stmt);
            
            // Commit transaction
            mysqli_commit($link);
            
            // Redirect to order confirmation
            header('Location: order_confirmation.php?order_id=' . $order_id);
            exit();
            
        } catch (Exception $e) {
            // Rollback transaction
            mysqli_rollback($link);
            $error = "Error processing order: " . $e->getMessage();
        }
    }
}

// If we get here, there was an error
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order Error</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="alert alert-danger">
            <h4>Order Processing Error</h4>
            <p><?php echo htmlspecialchars($error); ?></p>
            <a href="checkout_minimal.php" class="btn btn-primary">Back to Checkout</a>
        </div>
    </div>
</body>
</html>
