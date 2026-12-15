<?php
require_once "db_config.php";
session_start();

// Check if user is logged in
if (!isset($_SESSION['id'])) {
    header('Location: /login.php');
    exit();
}

$user_id = $_SESSION['id'];
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id <= 0) {
    header('Location: store.php');
    exit();
}

// Get order details
$order_sql = "SELECT o.*, u.first_name, u.last_name, u.email, u.phone_number 
              FROM orders o 
              LEFT JOIN users u ON o.user_id = u.id 
              WHERE o.id = ? AND o.user_id = ?";
$order_stmt = mysqli_prepare($link, $order_sql);
mysqli_stmt_bind_param($order_stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($order_stmt);
$order_result = mysqli_stmt_get_result($order_stmt);
$order = mysqli_fetch_assoc($order_result);
mysqli_stmt_close($order_stmt);

if (!$order) {
    header('Location: store.php');
    exit();
}

// Get order items
$items_sql = "SELECT oi.*, p.name as product_name, p.sku 
              FROM order_items oi 
              LEFT JOIN products p ON oi.product_id = p.id 
              WHERE oi.order_id = ?";
$items_stmt = mysqli_prepare($link, $items_sql);
mysqli_stmt_bind_param($items_stmt, "i", $order_id);
mysqli_stmt_execute($items_stmt);
$items_result = mysqli_stmt_get_result($items_stmt);
$order_items = mysqli_fetch_all($items_result, MYSQLI_ASSOC);
mysqli_stmt_close($items_stmt);

// Get store settings
$settings_sql = "SELECT setting_key, setting_value FROM store_settings";
$settings_result = mysqli_query($link, $settings_sql);
$settings = [];
while ($row = mysqli_fetch_assoc($settings_result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - <?php echo $settings['store_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .confirmation-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 40px 0;
            text-align: center;
        }
        .order-card {
            border: 2px solid #28a745;
            border-radius: 15px;
            padding: 30px;
            margin: 20px 0;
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
        .status-badge {
            font-size: 1.1em;
            padding: 8px 16px;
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
            
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="store.php">
                    <i class="fas fa-shopping-bag"></i> Continue Shopping
                </a>
            </div>
        </div>
    </nav>

    <!-- Confirmation Header -->
    <div class="confirmation-header">
        <div class="container">
            <i class="fas fa-check-circle fa-4x mb-3"></i>
            <h1>Order Confirmed!</h1>
            <p class="lead">Thank you for your purchase. Your order has been successfully placed.</p>
        </div>
    </div>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="order-card">
                    <div class="row">
                        <div class="col-md-6">
                            <h4><i class="fas fa-receipt"></i> Order Information</h4>
                            <p><strong>Order Number:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
                            <p><strong>Order Date:</strong> <?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></p>
                            <p><strong>Status:</strong> 
                                <span class="badge bg-warning status-badge"><?php echo ucfirst($order['status']); ?></span>
                            </p>
                            <p><strong>Payment Status:</strong> 
                                <span class="badge bg-info status-badge"><?php echo ucfirst($order['payment_status']); ?></span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <h4><i class="fas fa-user"></i> Customer Information</h4>
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone_number']); ?></p>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-shipping-fast"></i> Shipping Address</h5>
                    </div>
                    <div class="card-body">
                        <p><strong><?php echo htmlspecialchars($order['shipping_name']); ?></strong></p>
                        <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                        <p><?php echo htmlspecialchars($order['shipping_city'] . ', ' . $order['shipping_postal_code'] . ', ' . $order['shipping_country']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['shipping_phone']); ?></p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-box"></i> Order Items</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>SKU</th>
                                        <th>Quantity</th>
                                        <th>Unit Price</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($order_items as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="uploads/products/<?php echo $item['product_sku']; ?>.jpg" 
                                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                                         class="product-image me-3"
                                                         onerror="this.src='logo.png'">
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($item['product_sku']); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td>NT$ <?php echo number_format($item['unit_price'], 2); ?></td>
                                            <td><strong>NT$ <?php echo number_format($item['total_price'], 2); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-calculator"></i> Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Subtotal:</span>
                                    <span>NT$ <?php echo number_format($order['subtotal'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Shipping:</span>
                                    <span>
                                        <?php if ($order['shipping_amount'] == 0): ?>
                                            <span class="text-success">FREE</span>
                                        <?php else: ?>
                                            NT$ <?php echo number_format($order['shipping_amount'], 2); ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <?php if ($order['discount_amount'] > 0): ?>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Discount:</span>
                                        <span class="text-success">-NT$ <?php echo number_format($order['discount_amount'], 2); ?></span>
                                    </div>
                                <?php endif; ?>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <strong>Total:</strong>
                                    <strong>NT$ <?php echo number_format($order['total_amount'], 2); ?></strong>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-info">
                                    <h6><i class="fas fa-info-circle"></i> What's Next?</h6>
                                    <ul class="mb-0">
                                        <li>You will receive an email confirmation shortly</li>
                                        <li>We will process your order within 1-2 business days</li>
                                        <li>You will receive tracking information once shipped</li>
                                        <li>Expected delivery: 3-5 business days</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($order['notes']): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-sticky-note"></i> Order Notes</h5>
                        </div>
                        <div class="card-body">
                            <p><?php echo nl2br(htmlspecialchars($order['notes'])); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="text-center mt-4">
                    <a href="orders.php" class="btn btn-primary me-3">
                        <i class="fas fa-list"></i> View All Orders
                    </a>
                    <a href="store.php" class="btn btn-outline-primary">
                        <i class="fas fa-shopping-bag"></i> Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
