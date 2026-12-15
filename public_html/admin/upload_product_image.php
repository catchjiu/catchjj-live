<?php
require_once "../db_config.php";
session_start();

// Include the admin authentication helper
require_once "admin_auth.php";

// Check if the user has admin access
requireAdminAccess(['admin']);

$message = '';
$error = '';

// Handle image upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['product_image'])) {
    $product_id = intval($_POST['product_id']);
    $is_primary = isset($_POST['is_primary']) ? 1 : 0;
    $alt_text = mysqli_real_escape_string($link, $_POST['alt_text']);
    
    // Validate product exists
    $product_sql = "SELECT sku FROM products WHERE id = ?";
    $product_stmt = mysqli_prepare($link, $product_sql);
    mysqli_stmt_bind_param($product_stmt, "i", $product_id);
    mysqli_stmt_execute($product_stmt);
    $product_result = mysqli_stmt_get_result($product_stmt);
    $product = mysqli_fetch_assoc($product_result);
    mysqli_stmt_close($product_stmt);
    
    if (!$product) {
        $error = "Product not found!";
    } else {
        $upload_dir = "../uploads/products/";
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file = $_FILES['product_image'];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($file_extension, $allowed_extensions)) {
            $error = "Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.";
        } elseif ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
            $error = "File too large. Maximum size is 5MB.";
        } else {
            // Generate unique filename
            $filename = $product['sku'] . '-' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                // If this is set as primary, unset other primary images for this product
                if ($is_primary) {
                    $unset_primary_sql = "UPDATE product_images SET is_primary = 0 WHERE product_id = ?";
                    $unset_primary_stmt = mysqli_prepare($link, $unset_primary_sql);
                    mysqli_stmt_bind_param($unset_primary_stmt, "i", $product_id);
                    mysqli_stmt_execute($unset_primary_stmt);
                    mysqli_stmt_close($unset_primary_stmt);
                }
                
                // Get next sort order
                $sort_sql = "SELECT MAX(sort_order) as max_order FROM product_images WHERE product_id = ?";
                $sort_stmt = mysqli_prepare($link, $sort_sql);
                mysqli_stmt_bind_param($sort_stmt, "i", $product_id);
                mysqli_stmt_execute($sort_stmt);
                $sort_result = mysqli_stmt_get_result($sort_stmt);
                $sort_data = mysqli_fetch_assoc($sort_result);
                $next_sort_order = ($sort_data['max_order'] ?? 0) + 1;
                mysqli_stmt_close($sort_stmt);
                
                // Insert image record
                $insert_sql = "INSERT INTO product_images (product_id, image_url, alt_text, is_primary, sort_order) VALUES (?, ?, ?, ?, ?)";
                $insert_stmt = mysqli_prepare($link, $insert_sql);
                $image_url = "uploads/products/" . $filename;
                mysqli_stmt_bind_param($insert_stmt, "issii", $product_id, $image_url, $alt_text, $is_primary, $next_sort_order);
                
                if (mysqli_stmt_execute($insert_stmt)) {
                    $message = "Image uploaded successfully!";
                } else {
                    $error = "Error saving image record: " . mysqli_error($link);
                    // Delete the uploaded file if database insert failed
                    unlink($file_path);
                }
                mysqli_stmt_close($insert_stmt);
            } else {
                $error = "Error uploading file.";
            }
        }
    }
}

// Handle image deletion
if (isset($_GET['delete_image'])) {
    $image_id = intval($_GET['delete_image']);
    
    // Get image info
    $img_sql = "SELECT image_url FROM product_images WHERE id = ?";
    $img_stmt = mysqli_prepare($link, $img_sql);
    mysqli_stmt_bind_param($img_stmt, "i", $image_id);
    mysqli_stmt_execute($img_stmt);
    $img_result = mysqli_stmt_get_result($img_stmt);
    $img_data = mysqli_fetch_assoc($img_result);
    mysqli_stmt_close($img_stmt);
    
    if ($img_data) {
        // Delete file
        $file_path = "../" . $img_data['image_url'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Delete database record
        $delete_sql = "DELETE FROM product_images WHERE id = ?";
        $delete_stmt = mysqli_prepare($link, $delete_sql);
        mysqli_stmt_bind_param($delete_stmt, "i", $image_id);
        mysqli_stmt_execute($delete_stmt);
        mysqli_stmt_close($delete_stmt);
        
        $message = "Image deleted successfully!";
    }
}

// Handle setting primary image
if (isset($_GET['set_primary'])) {
    $image_id = intval($_GET['set_primary']);
    
    // Get product_id
    $prod_sql = "SELECT product_id FROM product_images WHERE id = ?";
    $prod_stmt = mysqli_prepare($link, $prod_sql);
    mysqli_stmt_bind_param($prod_stmt, "i", $image_id);
    mysqli_stmt_execute($prod_stmt);
    $prod_result = mysqli_stmt_get_result($prod_stmt);
    $prod_data = mysqli_fetch_assoc($prod_result);
    mysqli_stmt_close($prod_stmt);
    
    if ($prod_data) {
        // Unset other primary images
        $unset_sql = "UPDATE product_images SET is_primary = 0 WHERE product_id = ?";
        $unset_stmt = mysqli_prepare($link, $unset_sql);
        mysqli_stmt_bind_param($unset_stmt, "i", $prod_data['product_id']);
        mysqli_stmt_execute($unset_stmt);
        mysqli_stmt_close($unset_stmt);
        
        // Set this image as primary
        $set_sql = "UPDATE product_images SET is_primary = 1 WHERE id = ?";
        $set_stmt = mysqli_prepare($link, $set_sql);
        mysqli_stmt_bind_param($set_stmt, "i", $image_id);
        mysqli_stmt_execute($set_stmt);
        mysqli_stmt_close($set_stmt);
        
        $message = "Primary image updated!";
    }
}

// Get products for dropdown
$products_sql = "SELECT id, name, sku FROM products ORDER BY name";
$products_result = mysqli_query($link, $products_sql);
$products = mysqli_fetch_all($products_result, MYSQLI_ASSOC);

// Get product images if product is selected
$product_images = [];
if (isset($_GET['product_id'])) {
    $selected_product_id = intval($_GET['product_id']);
    $images_sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC";
    $images_stmt = mysqli_prepare($link, $images_sql);
    mysqli_stmt_bind_param($images_stmt, "i", $selected_product_id);
    mysqli_stmt_execute($images_stmt);
    $images_result = mysqli_stmt_get_result($images_stmt);
    $product_images = mysqli_fetch_all($images_result, MYSQLI_ASSOC);
    mysqli_stmt_close($images_stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Product Images - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .product-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #dee2e6;
        }
        .primary-badge {
            position: absolute;
            top: 5px;
            right: 5px;
            background: #28a745;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7em;
        }
        .image-card {
            position: relative;
            transition: transform 0.2s;
        }
        .image-card:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 bg-dark text-white p-3">
                <h4>Admin Panel</h4>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link text-white" href="admin_dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="manage_products.php">
                            <i class="fas fa-box"></i> Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white active" href="upload_product_image.php">
                            <i class="fas fa-image"></i> Upload Images
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="manage_orders.php">
                            <i class="fas fa-shopping-cart"></i> Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-image"></i> Upload Product Images</h2>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Upload Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Upload New Image</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="product_id" class="form-label">Select Product *</label>
                                        <select class="form-select" id="product_id" name="product_id" required onchange="loadProductImages()">
                                            <option value="">Choose a product...</option>
                                            <?php foreach ($products as $product): ?>
                                                <option value="<?php echo $product['id']; ?>" <?php echo (isset($_GET['product_id']) && $_GET['product_id'] == $product['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($product['name']); ?> (<?php echo htmlspecialchars($product['sku']); ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="product_image" class="form-label">Image File *</label>
                                        <input type="file" class="form-control" id="product_image" name="product_image" accept="image/*" required>
                                        <div class="form-text">Max size: 5MB. Supported formats: JPG, PNG, GIF, WebP</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="alt_text" class="form-label">Alt Text</label>
                                        <input type="text" class="form-control" id="alt_text" name="alt_text" placeholder="Describe the image for accessibility">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" id="is_primary" name="is_primary">
                                            <label class="form-check-label" for="is_primary">
                                                Set as primary image
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload"></i> Upload Image
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Product Images -->
                <?php if (!empty($product_images)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5>Product Images</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($product_images as $image): ?>
                                    <div class="col-md-3 mb-3">
                                        <div class="card image-card">
                                            <div class="position-relative">
                                                <img src="../<?php echo htmlspecialchars($image['image_url']); ?>" 
                                                     alt="<?php echo htmlspecialchars($image['alt_text']); ?>" 
                                                     class="product-image w-100">
                                                <?php if ($image['is_primary']): ?>
                                                    <span class="primary-badge">PRIMARY</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="card-body p-2">
                                                <small class="text-muted">
                                                    Sort: <?php echo $image['sort_order']; ?><br>
                                                    <?php echo date('M d, Y', strtotime($image['created_at'])); ?>
                                                </small>
                                                <div class="mt-2">
                                                    <a href="?set_primary=<?php echo $image['id']; ?>&product_id=<?php echo $image['product_id']; ?>" 
                                                       class="btn btn-sm btn-outline-success" 
                                                       onclick="return confirm('Set as primary image?')">
                                                        <i class="fas fa-star"></i>
                                                    </a>
                                                    <a href="?delete_image=<?php echo $image['id']; ?>&product_id=<?php echo $image['product_id']; ?>" 
                                                       class="btn btn-sm btn-outline-danger" 
                                                       onclick="return confirm('Delete this image?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadProductImages() {
            const productId = document.getElementById('product_id').value;
            if (productId) {
                window.location.href = '?product_id=' + productId;
            }
        }
    </script>
</body>
</html>
