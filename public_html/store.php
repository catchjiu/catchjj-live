<?php
require_once "db_config.php";
session_start();

// Get store settings
$settings_sql = "SELECT setting_key, setting_value FROM store_settings";
$settings_result = mysqli_query($link, $settings_sql);
$settings = [];
while ($row = mysqli_fetch_assoc($settings_result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Check if store is active
if (!$settings['is_store_active']) {
    die("Store is temporarily under maintenance. Please check back later.");
}

// Get filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($link, $_GET['search']) : '';
$category = isset($_GET['category']) ? mysqli_real_escape_string($link, $_GET['category']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Build where conditions
$where_conditions = ["is_active = 1"];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR name_zh LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $param_types .= "sss";
}

if (!empty($category)) {
    $where_conditions[] = "category = ?";
    $params[] = $category;
    $param_types .= "s";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Build order clause
$order_clause = "ORDER BY ";
switch ($sort) {
    case 'price_low':
        $order_clause .= "price ASC";
        break;
    case 'price_high':
        $order_clause .= "price DESC";
        break;
    case 'name':
        $order_clause .= "name ASC";
        break;
    case 'featured':
        $order_clause .= "is_featured DESC, created_at DESC";
        break;
    default:
        $order_clause .= "created_at DESC";
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM products $where_clause";
if (!empty($params)) {
    $count_stmt = mysqli_prepare($link, $count_sql);
    mysqli_stmt_bind_param($count_stmt, $param_types, ...$params);
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $total_products = mysqli_fetch_assoc($count_result)['total'];
    mysqli_stmt_close($count_stmt);
} else {
    $count_result = mysqli_query($link, $count_sql);
    $total_products = mysqli_fetch_assoc($count_result)['total'];
}

$total_pages = ceil($total_products / $limit);

// Get products
$sql = "SELECT * FROM products $where_clause $order_clause LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$param_types .= "ii";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, $param_types, ...$params);
mysqli_stmt_execute($stmt);
$products_result = mysqli_stmt_get_result($stmt);
$products = mysqli_fetch_all($products_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Get categories
$categories_sql = "SELECT DISTINCT category, category_zh FROM products WHERE is_active = 1 AND category IS NOT NULL ORDER BY category";
$categories_result = mysqli_query($link, $categories_sql);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

// Get cart count
$cart_count = 0;
if (isset($_SESSION['id'])) {
    $cart_sql = "SELECT SUM(quantity) as total FROM shopping_cart WHERE user_id = ?";
    $cart_stmt = mysqli_prepare($link, $cart_sql);
    mysqli_stmt_bind_param($cart_stmt, "i", $_SESSION['id']);
    mysqli_stmt_execute($cart_stmt);
    $cart_result = mysqli_stmt_get_result($cart_stmt);
    $cart_data = mysqli_fetch_assoc($cart_result);
    $cart_count = $cart_data['total'] ?? 0;
    mysqli_stmt_close($cart_stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/google_analytics.php'; ?>
    <title><?php echo $settings['store_name']; ?> - Online Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&family=Noto+Sans+TC:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/cjj-auth.css">
    <link rel="stylesheet" href="/css/cjj-public.css">
    <style>
        .hero-section {
            padding: 48px 0;
        }
        .product-card {
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .product-image {
            height: 250px;
            object-fit: cover;
            width: 100%;
        }
        .price {
            font-size: 1.2em;
            font-weight: bold;
            color: #e74c3c;
        }
        .compare-price {
            text-decoration: line-through;
            color: #95a5a6;
            font-size: 0.9em;
        }
        .featured-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            color: #000;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .stock-low {
            color: #e74c3c;
            font-weight: bold;
        }
        .stock-out {
            color: #95a5a6;
            font-style: italic;
        }
        .cart-icon {
            position: relative;
        }
        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7em;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5em;
        }
        .footer {
            background: #2c3e50;
            color: white;
            padding: 40px 0;
            margin-top: 60px;
        }
    </style>
</head>
<body class="cjj-public">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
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
                    <?php foreach ($categories as $cat): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="?category=<?php echo urlencode($cat['category']); ?>">
                                <?php echo htmlspecialchars($cat['category']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link cart-icon" href="cart.php">
                            <i class="fas fa-shopping-cart"></i>
                            <?php if ($cart_count > 0): ?>
                                <span class="cart-badge"><?php echo $cart_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if (isset($_SESSION['id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['first_name']); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="cart.php">Shopping Cart</a></li>
                                <li><a class="dropdown-item" href="orders.php">My Orders</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="signup.html">Sign Up</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 mb-4"><?php echo $settings['store_name']; ?></h1>
            <p class="lead mb-4"><?php echo $settings['store_name_zh']; ?></p>
            <p class="lead">Premium Brazilian Jiu Jitsu Equipment & Apparel</p>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="container my-4">
        <div class="row">
            <div class="col-md-8">
                <form method="GET" class="d-flex">
                    <input type="text" class="form-control me-2" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                </form>
            </div>
            <div class="col-md-4">
                <form method="GET" class="d-flex">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                    <select name="sort" class="form-select" onchange="this.form.submit()">
                        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="featured" <?php echo $sort === 'featured' ? 'selected' : ''; ?>>Featured</option>
                        <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name A-Z</option>
                    </select>
                </form>
            </div>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="container my-4">
        <?php if (empty($products)): ?>
            <div class="text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h3>No products found</h3>
                <p class="text-muted">Try adjusting your search or filter criteria</p>
                <a href="store.php" class="btn btn-primary">View All Products</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($products as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card product-card h-100">
                            <div class="position-relative">
                                <img src="uploads/products/<?php echo $product['sku']; ?>.jpg" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     class="card-img-top product-image"
                                     onerror="this.src='/img/no-photo.svg'">
                                <?php if ($product['is_featured']): ?>
                                    <div class="featured-badge">FEATURED</div>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="card-text text-muted small"><?php echo htmlspecialchars($product['name_zh']); ?></p>
                                
                                <div class="mb-2">
                                    <span class="price">NT$ <?php echo number_format($product['price'], 2); ?></span>
                                    <?php if ($product['compare_price']): ?>
                                        <span class="compare-price ms-2">NT$ <?php echo number_format($product['compare_price'], 2); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-2">
                                    <?php if ($product['stock_quantity'] == 0): ?>
                                        <span class="stock-out">Out of Stock</span>
                                    <?php elseif ($product['stock_quantity'] <= $product['low_stock_threshold']): ?>
                                        <span class="stock-low">Only <?php echo $product['stock_quantity']; ?> left</span>
                                    <?php else: ?>
                                        <span class="text-success">In Stock</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mt-auto">
                                    <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary w-100 mb-2">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <?php if ($product['stock_quantity'] > 0): ?>
                                        <button class="btn btn-primary w-100" onclick="addToCart(<?php echo $product['id']; ?>)">
                                            <i class="fas fa-cart-plus"></i> Add to Cart
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-secondary w-100" disabled>
                                            <i class="fas fa-times"></i> Out of Stock
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Products pagination">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><?php echo $settings['store_name']; ?></h5>
                    <p><?php echo $settings['store_name_zh']; ?></p>
                    <p>Premium Brazilian Jiu Jitsu Equipment & Apparel</p>
                </div>
                <div class="col-md-4">
                    <h5>Contact Info</h5>
                    <p><i class="fas fa-envelope"></i> <?php echo $settings['store_email']; ?></p>
                    <p><i class="fas fa-phone"></i> <?php echo $settings['store_phone']; ?></p>
                    <p><i class="fas fa-map-marker-alt"></i> <?php echo $settings['store_address']; ?></p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="store.php" class="text-light">All Products</a></li>
                        <li><a href="cart.php" class="text-light">Shopping Cart</a></li>
                        <?php if (isset($_SESSION['id'])): ?>
                            <li><a href="orders.php" class="text-light">My Orders</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center">
                <p>&copy; 2024 <?php echo $settings['store_name']; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function addToCart(productId) {
            <?php if (!isset($_SESSION['id'])): ?>
                alert('Please login to add items to cart');
                window.location.href = '/login.php';
                return;
            <?php endif; ?>
            
            fetch('add_to_cart_simple.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId + '&quantity=1'
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                return response.text().then(text => {
                    console.log('Response text:', text);
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('JSON parse error:', e);
                        console.error('Response was not JSON:', text);
                        throw new Error('Server returned non-JSON response: ' + text.substring(0, 200));
                    }
                });
            })
            .then(data => {
                console.log('Parsed data:', data);
                if (data.success) {
                    // Update cart count
                    const cartBadge = document.querySelector('.cart-badge');
                    if (cartBadge) {
                        cartBadge.textContent = data.cart_count;
                    } else {
                        // Create cart badge if it doesn't exist
                        const cartIcon = document.querySelector('.cart-icon');
                        const badge = document.createElement('span');
                        badge.className = 'cart-badge';
                        badge.textContent = data.cart_count;
                        cartIcon.appendChild(badge);
                    }
                    
                    // Show success message
                    const button = event.target;
                    const originalText = button.innerHTML;
                    button.innerHTML = '<i class="fas fa-check"></i> Added!';
                    button.classList.remove('btn-primary');
                    button.classList.add('btn-success');
                    
                    setTimeout(() => {
                        button.innerHTML = originalText;
                        button.classList.remove('btn-success');
                        button.classList.add('btn-primary');
                    }, 2000);
                } else {
                    alert('Error adding to cart: ' + data.message);
                    if (data.debug) {
                        console.log('Debug info:', data.debug);
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error adding to cart: ' + error.message);
            });
        }
    </script>
</body>
</html>
