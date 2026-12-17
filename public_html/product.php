<?php
require_once "db_config.php";
session_start();

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    header('Location: store.php');
    exit();
}

// Get product details
$product_sql = "SELECT * FROM products WHERE id = ? AND is_active = 1";
$product_stmt = mysqli_prepare($link, $product_sql);
mysqli_stmt_bind_param($product_stmt, "i", $product_id);
mysqli_stmt_execute($product_stmt);
$product_result = mysqli_stmt_get_result($product_stmt);
$product = mysqli_fetch_assoc($product_result);
mysqli_stmt_close($product_stmt);

if (!$product) {
    header('Location: store.php');
    exit();
}

// Get product images
$images_sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, is_primary DESC";
$images_stmt = mysqli_prepare($link, $images_sql);
mysqli_stmt_bind_param($images_stmt, "i", $product_id);
mysqli_stmt_execute($images_stmt);
$images_result = mysqli_stmt_get_result($images_stmt);
$product_images = mysqli_fetch_all($images_result, MYSQLI_ASSOC);
mysqli_stmt_close($images_stmt);

// Get related products
$related_sql = "SELECT * FROM products WHERE category = ? AND id != ? AND is_active = 1 ORDER BY is_featured DESC, created_at DESC LIMIT 4";
$related_stmt = mysqli_prepare($link, $related_sql);
mysqli_stmt_bind_param($related_stmt, "si", $product['category'], $product_id);
mysqli_stmt_execute($related_stmt);
$related_result = mysqli_stmt_get_result($related_stmt);
$related_products = mysqli_fetch_all($related_result, MYSQLI_ASSOC);
mysqli_stmt_close($related_stmt);

// Get store settings
$settings_sql = "SELECT setting_key, setting_value FROM store_settings";
$settings_result = mysqli_query($link, $settings_sql);
$settings = [];
while ($row = mysqli_fetch_assoc($settings_result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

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
    <title><?php echo htmlspecialchars($product['name']); ?> - <?php echo $settings['store_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&family=Noto+Sans+TC:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/cjj-auth.css">
    <link rel="stylesheet" href="/css/cjj-public.css">
    <style>
        .product-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 10px;
        }
        .thumbnail-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: border-color 0.3s;
        }
        .thumbnail-image:hover,
        .thumbnail-image.active {
            border-color: #007bff;
        }
        .price {
            font-size: 2em;
            font-weight: bold;
            color: #e74c3c;
        }
        .compare-price {
            text-decoration: line-through;
            color: #95a5a6;
            font-size: 1.2em;
        }
        .featured-badge {
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            color: #000;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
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
        .quantity-input {
            width: 80px;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5em;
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
        .related-product-card {
            transition: transform 0.3s;
        }
        .related-product-card:hover {
            transform: translateY(-5px);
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

    <div class="container my-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="store.php">Store</a></li>
                <li class="breadcrumb-item"><a href="store.php?category=<?php echo urlencode($product['category']); ?>"><?php echo htmlspecialchars($product['category']); ?></a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>

        <div class="row">
            <!-- Product Images -->
            <div class="col-lg-6">
                <div class="mb-3">
                    <img id="main-image" src="uploads/products/<?php echo $product['sku']; ?>.jpg" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                         class="product-image"
                         onerror="this.src='/img/no-photo.svg'">
                </div>
                
                <?php if (!empty($product_images)): ?>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($product_images as $index => $image): ?>
                            <img src="<?php echo htmlspecialchars($image['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($image['alt_text']); ?>" 
                                 class="thumbnail-image <?php echo $index === 0 ? 'active' : ''; ?>"
                                 onclick="changeMainImage('<?php echo htmlspecialchars($image['image_url']); ?>', this)">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Product Details -->
            <div class="col-lg-6">
                <div class="mb-3">
                    <?php if ($product['is_featured']): ?>
                        <span class="featured-badge">FEATURED</span>
                    <?php endif; ?>
                </div>
                
                <h1 class="mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
                <p class="text-muted mb-3"><?php echo htmlspecialchars($product['name_zh']); ?></p>
                
                <div class="mb-3">
                    <span class="price">NT$ <?php echo number_format($product['price'], 2); ?></span>
                    <?php if ($product['compare_price']): ?>
                        <span class="compare-price ms-3">NT$ <?php echo number_format($product['compare_price'], 2); ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="mb-3">
                    <strong>SKU:</strong> <?php echo htmlspecialchars($product['sku']); ?>
                </div>
                
                <div class="mb-3">
                    <strong>Category:</strong> <?php echo htmlspecialchars($product['category']); ?>
                </div>
                
                <?php if ($product['brand']): ?>
                    <div class="mb-3">
                        <strong>Brand:</strong> <?php echo htmlspecialchars($product['brand']); ?>
                    </div>
                <?php endif; ?>
                
                <div class="mb-3">
                    <?php if ($product['stock_quantity'] == 0): ?>
                        <span class="stock-out">Out of Stock</span>
                    <?php elseif ($product['stock_quantity'] <= $product['low_stock_threshold']): ?>
                        <span class="stock-low">Only <?php echo $product['stock_quantity']; ?> left in stock</span>
                    <?php else: ?>
                        <span class="text-success">In Stock</span>
                    <?php endif; ?>
                </div>
                
                <?php if ($product['description']): ?>
                    <div class="mb-4">
                        <h5>Description</h5>
                        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($product['description_zh']): ?>
                    <div class="mb-4">
                        <h5>Description (Chinese)</h5>
                        <p><?php echo nl2br(htmlspecialchars($product['description_zh'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <!-- Product Specifications -->
                <div class="mb-4">
                    <h5>Specifications</h5>
                    <div class="row">
                        <?php if ($product['weight']): ?>
                            <div class="col-md-6">
                                <strong>Weight:</strong> <?php echo $product['weight']; ?> kg
                            </div>
                        <?php endif; ?>
                        <?php if ($product['dimensions']): ?>
                            <div class="col-md-6">
                                <strong>Dimensions:</strong> <?php echo htmlspecialchars($product['dimensions']); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($product['color']): ?>
                            <div class="col-md-6">
                                <strong>Color:</strong> <?php echo htmlspecialchars($product['color']); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($product['size']): ?>
                            <div class="col-md-6">
                                <strong>Size:</strong> <?php echo htmlspecialchars($product['size']); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($product['material']): ?>
                            <div class="col-md-6">
                                <strong>Material:</strong> <?php echo htmlspecialchars($product['material']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Add to Cart -->
                <div class="card">
                    <div class="card-body">
                        <h5>Add to Cart</h5>
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <label for="quantity" class="form-label">Quantity:</label>
                                <div class="input-group">
                                    <button class="btn btn-outline-secondary" type="button" onclick="changeQuantity(-1)">-</button>
                                    <input type="number" class="form-control text-center quantity-input" id="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>">
                                    <button class="btn btn-outline-secondary" type="button" onclick="changeQuantity(1)">+</button>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <button class="btn btn-primary btn-lg w-100" onclick="addToCart()" 
                                        <?php echo $product['stock_quantity'] == 0 ? 'disabled' : ''; ?>>
                                    <i class="fas fa-cart-plus"></i> 
                                    <?php echo $product['stock_quantity'] == 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if (!empty($related_products)): ?>
            <div class="mt-5">
                <h3>Related Products</h3>
                <div class="row">
                    <?php foreach ($related_products as $related): ?>
                        <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                            <div class="card related-product-card h-100">
                                <img src="uploads/products/<?php echo $related['sku']; ?>.jpg" 
                                     alt="<?php echo htmlspecialchars($related['name']); ?>" 
                                     class="card-img-top" 
                                     style="height: 200px; object-fit: cover;"
                                     onerror="this.src='/img/no-photo.svg'">
                                <div class="card-body d-flex flex-column">
                                    <h6 class="card-title"><?php echo htmlspecialchars($related['name']); ?></h6>
                                    <p class="card-text text-muted small"><?php echo htmlspecialchars($related['name_zh']); ?></p>
                                    <div class="mt-auto">
                                        <div class="mb-2">
                                            <strong class="text-danger">NT$ <?php echo number_format($related['price'], 2); ?></strong>
                                        </div>
                                        <a href="product.php?id=<?php echo $related['id']; ?>" class="btn btn-outline-primary btn-sm w-100">
                                            View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeMainImage(imageSrc, thumbnail) {
            document.getElementById('main-image').src = imageSrc;
            
            // Update active thumbnail
            document.querySelectorAll('.thumbnail-image').forEach(img => img.classList.remove('active'));
            thumbnail.classList.add('active');
        }
        
        function changeQuantity(delta) {
            const quantityInput = document.getElementById('quantity');
            const currentValue = parseInt(quantityInput.value);
            const newValue = currentValue + delta;
            const maxValue = parseInt(quantityInput.max);
            
            if (newValue >= 1 && newValue <= maxValue) {
                quantityInput.value = newValue;
            }
        }
        
        function addToCart() {
            <?php if (!isset($_SESSION['id'])): ?>
                alert('Please login to add items to cart');
                window.location.href = '/login.php';
                return;
            <?php endif; ?>
            
            const quantity = document.getElementById('quantity').value;
            
            fetch('add_to_cart_simple.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=<?php echo $product['id']; ?>&quantity=' + quantity
            })
            .then(response => {
                console.log('Response status:', response.status);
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
