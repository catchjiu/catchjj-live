<?php
require_once "db_config.php";
session_start();

// Check if user is logged in
if (!isset($_SESSION['id'])) {
    header('Location: /login.php');
    exit();
}

$user_id = $_SESSION['id'];

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build where conditions
$where_conditions = ["o.user_id = ?"];
$params = [$user_id];
$param_types = 'i';

if (!empty($status_filter)) {
    $where_conditions[] = "o.status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM orders o $where_clause";
$count_stmt = mysqli_prepare($link, $count_sql);
mysqli_stmt_bind_param($count_stmt, $param_types, ...$params);
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_orders = mysqli_fetch_assoc($count_result)['total'];
mysqli_stmt_close($count_stmt);

$total_pages = ceil($total_orders / $limit);

// Get orders
$sql = "SELECT o.*, 
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
        FROM orders o 
        $where_clause 
        ORDER BY o.created_at DESC 
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$param_types .= 'ii';

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, $param_types, ...$params);
mysqli_stmt_execute($stmt);
$orders_result = mysqli_stmt_get_result($stmt);
$orders = mysqli_fetch_all($orders_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Get order details for modal
$order_details = null;
$order_items = [];
if (isset($_GET['view'])) {
    $order_id = intval($_GET['view']);
    
    // Verify order belongs to user
    $order_sql = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
    $order_stmt = mysqli_prepare($link, $order_sql);
    mysqli_stmt_bind_param($order_stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($order_stmt);
    $order_result = mysqli_stmt_get_result($order_stmt);
    $order_details = mysqli_fetch_assoc($order_result);
    mysqli_stmt_close($order_stmt);
    
    if ($order_details) {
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
    }
}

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
    <title>My Orders - <?php echo $settings['store_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .status-badge {
            font-size: 0.9em;
            padding: 6px 12px;
        }
        .order-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border-left: 4px solid #007bff;
        }
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5em;
        }
        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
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
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">Shopping Cart</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="orders.php">My Orders</a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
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
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="row">
            <div class="col-12">
                <h2><i class="fas fa-shopping-bag"></i> My Orders</h2>
                <hr>
            </div>
        </div>

        <!-- Filters -->
        <div class="row mb-4">
            <div class="col-md-6">
                <form method="GET" class="d-flex">
                    <select name="status" class="form-select me-2" onchange="this.form.submit()">
                        <option value="">All Orders</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="shipped" <?php echo $status_filter === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                        <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </form>
            </div>
        </div>

        <?php if (empty($orders)): ?>
            <div class="text-center py-5">
                <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                <h3>No orders found</h3>
                <p class="text-muted">
                    <?php if ($status_filter): ?>
                        No orders found with status "<?php echo ucfirst($status_filter); ?>"
                    <?php else: ?>
                        You haven't placed any orders yet.
                    <?php endif; ?>
                </p>
                <a href="store.php" class="btn btn-primary">
                    <i class="fas fa-shopping-bag"></i> Start Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($orders as $order): ?>
                    <div class="col-12 mb-3">
                        <div class="card order-card">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-3">
                                        <h6 class="mb-1">Order #<?php echo htmlspecialchars($order['order_number']); ?></h6>
                                        <small class="text-muted"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></small>
                                    </div>
                                    <div class="col-md-2">
                                        <span class="badge bg-info"><?php echo $order['item_count']; ?> items</span>
                                    </div>
                                    <div class="col-md-2">
                                        <?php
                                        $status_colors = [
                                            'pending' => 'warning',
                                            'processing' => 'info',
                                            'shipped' => 'primary',
                                            'delivered' => 'success',
                                            'cancelled' => 'danger',
                                            'refunded' => 'secondary'
                                        ];
                                        $color = $status_colors[$order['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $color; ?> status-badge"><?php echo ucfirst($order['status']); ?></span>
                                    </div>
                                    <div class="col-md-2">
                                        <?php
                                        $payment_colors = [
                                            'pending' => 'warning',
                                            'paid' => 'success',
                                            'failed' => 'danger',
                                            'refunded' => 'secondary'
                                        ];
                                        $payment_color = $payment_colors[$order['payment_status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $payment_color; ?> status-badge"><?php echo ucfirst($order['payment_status']); ?></span>
                                    </div>
                                    <div class="col-md-2">
                                        <strong>NT$ <?php echo number_format($order['total_amount'], 2); ?></strong>
                                    </div>
                                    <div class="col-md-1">
                                        <a href="?view=<?php echo $order['id']; ?>" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#orderDetailsModal">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Orders pagination">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($order_details): ?>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Order Information</h6>
                                <p><strong>Order Number:</strong> <?php echo htmlspecialchars($order_details['order_number']); ?></p>
                                <p><strong>Date:</strong> <?php echo date('M d, Y H:i', strtotime($order_details['created_at'])); ?></p>
                                <p><strong>Status:</strong> 
                                    <span class="badge bg-<?php echo $status_colors[$order_details['status']] ?? 'secondary'; ?>">
                                        <?php echo ucfirst($order_details['status']); ?>
                                    </span>
                                </p>
                                <p><strong>Payment Status:</strong> 
                                    <span class="badge bg-<?php echo $payment_colors[$order_details['payment_status']] ?? 'secondary'; ?>">
                                        <?php echo ucfirst($order_details['payment_status']); ?>
                                    </span>
                                </p>
                                <?php if ($order_details['tracking_number']): ?>
                                    <p><strong>Tracking Number:</strong> <?php echo htmlspecialchars($order_details['tracking_number']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <h6>Shipping Address</h6>
                                <p><strong><?php echo htmlspecialchars($order_details['shipping_name']); ?></strong></p>
                                <p><?php echo nl2br(htmlspecialchars($order_details['shipping_address'])); ?></p>
                                <p><?php echo htmlspecialchars($order_details['shipping_city'] . ', ' . $order_details['shipping_postal_code']); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($order_details['shipping_phone']); ?></p>
                            </div>
                        </div>

                        <hr>

                        <h6>Order Items</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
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
                                                         class="product-image me-2"
                                                         onerror="this.src='logo.png'">
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($item['product_sku']); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td>NT$ <?php echo number_format($item['unit_price'], 2); ?></td>
                                            <td>NT$ <?php echo number_format($item['total_price'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <hr>

                        <div class="row">
                            <div class="col-md-6">
                                <h6>Order Summary</h6>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Subtotal:</span>
                                    <span>NT$ <?php echo number_format($order_details['subtotal'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Shipping:</span>
                                    <span>
                                        <?php if ($order_details['shipping_amount'] == 0): ?>
                                            <span class="text-success">FREE</span>
                                        <?php else: ?>
                                            NT$ <?php echo number_format($order_details['shipping_amount'], 2); ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <?php if ($order_details['discount_amount'] > 0): ?>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span>Discount:</span>
                                        <span class="text-success">-NT$ <?php echo number_format($order_details['discount_amount'], 2); ?></span>
                                    </div>
                                <?php endif; ?>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <strong>Total:</strong>
                                    <strong>NT$ <?php echo number_format($order_details['total_amount'], 2); ?></strong>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show order details modal if viewing
        <?php if ($order_details): ?>
            document.addEventListener('DOMContentLoaded', function() {
                new bootstrap.Modal(document.getElementById('orderDetailsModal')).show();
            });
        <?php endif; ?>
    </script>
</body>
</html>
