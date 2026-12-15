<?php
require_once "../db_config.php";
session_start();

// Include the admin authentication helper
require_once "admin_auth.php";

// Check if the user has admin access
requireAdminAccess(['admin']);

$user_id = $_SESSION['id'];
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_product':
                $name = mysqli_real_escape_string($link, $_POST['name']);
                $name_zh = mysqli_real_escape_string($link, $_POST['name_zh']);
                $description = mysqli_real_escape_string($link, $_POST['description']);
                $description_zh = mysqli_real_escape_string($link, $_POST['description_zh']);
                $price = floatval($_POST['price']);
                $compare_price = !empty($_POST['compare_price']) ? floatval($_POST['compare_price']) : null;
                $sku = mysqli_real_escape_string($link, $_POST['sku']);
                $category = mysqli_real_escape_string($link, $_POST['category']);
                $category_zh = mysqli_real_escape_string($link, $_POST['category_zh']);
                $brand = mysqli_real_escape_string($link, $_POST['brand']);
                $weight = !empty($_POST['weight']) ? floatval($_POST['weight']) : null;
                $dimensions = mysqli_real_escape_string($link, $_POST['dimensions']);
                $color = mysqli_real_escape_string($link, $_POST['color']);
                $size = mysqli_real_escape_string($link, $_POST['size']);
                $material = mysqli_real_escape_string($link, $_POST['material']);
                $stock_quantity = intval($_POST['stock_quantity']);
                $low_stock_threshold = intval($_POST['low_stock_threshold']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $is_featured = isset($_POST['is_featured']) ? 1 : 0;
                $meta_title = mysqli_real_escape_string($link, $_POST['meta_title']);
                $meta_description = mysqli_real_escape_string($link, $_POST['meta_description']);

                $sql = "INSERT INTO products (name, name_zh, description, description_zh, price, compare_price, sku, category, category_zh, brand, weight, dimensions, color, size, material, stock_quantity, low_stock_threshold, is_active, is_featured, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = mysqli_prepare($link, $sql);
                mysqli_stmt_bind_param($stmt, "sssssdssssssssssiisss", $name, $name_zh, $description, $description_zh, $price, $compare_price, $sku, $category, $category_zh, $brand, $weight, $dimensions, $color, $size, $material, $stock_quantity, $low_stock_threshold, $is_active, $is_featured, $meta_title, $meta_description);
                
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Product added successfully!";
                } else {
                    $error = "Error adding product: " . mysqli_error($link);
                }
                mysqli_stmt_close($stmt);
                break;

            case 'update_product':
                $product_id = intval($_POST['product_id']);
                $name = mysqli_real_escape_string($link, $_POST['name']);
                $name_zh = mysqli_real_escape_string($link, $_POST['name_zh']);
                $description = mysqli_real_escape_string($link, $_POST['description']);
                $description_zh = mysqli_real_escape_string($link, $_POST['description_zh']);
                $price = floatval($_POST['price']);
                $compare_price = !empty($_POST['compare_price']) ? floatval($_POST['compare_price']) : null;
                $sku = mysqli_real_escape_string($link, $_POST['sku']);
                $category = mysqli_real_escape_string($link, $_POST['category']);
                $category_zh = mysqli_real_escape_string($link, $_POST['category_zh']);
                $brand = mysqli_real_escape_string($link, $_POST['brand']);
                $weight = !empty($_POST['weight']) ? floatval($_POST['weight']) : null;
                $dimensions = mysqli_real_escape_string($link, $_POST['dimensions']);
                $color = mysqli_real_escape_string($link, $_POST['color']);
                $size = mysqli_real_escape_string($link, $_POST['size']);
                $material = mysqli_real_escape_string($link, $_POST['material']);
                $stock_quantity = intval($_POST['stock_quantity']);
                $low_stock_threshold = intval($_POST['low_stock_threshold']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $is_featured = isset($_POST['is_featured']) ? 1 : 0;
                $meta_title = mysqli_real_escape_string($link, $_POST['meta_title']);
                $meta_description = mysqli_real_escape_string($link, $_POST['meta_description']);

                $sql = "UPDATE products SET name=?, name_zh=?, description=?, description_zh=?, price=?, compare_price=?, sku=?, category=?, category_zh=?, brand=?, weight=?, dimensions=?, color=?, size=?, material=?, stock_quantity=?, low_stock_threshold=?, is_active=?, is_featured=?, meta_title=?, meta_description=? WHERE id=?";
                
                $stmt = mysqli_prepare($link, $sql);
                mysqli_stmt_bind_param($stmt, "sssssdssssssssssiisssi", $name, $name_zh, $description, $description_zh, $price, $compare_price, $sku, $category, $category_zh, $brand, $weight, $dimensions, $color, $size, $material, $stock_quantity, $low_stock_threshold, $is_active, $is_featured, $meta_title, $meta_description, $product_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Product updated successfully!";
                } else {
                    $error = "Error updating product: " . mysqli_error($link);
                }
                mysqli_stmt_close($stmt);
                break;

            case 'delete_product':
                $product_id = intval($_POST['product_id']);
                $sql = "DELETE FROM products WHERE id = ?";
                $stmt = mysqli_prepare($link, $sql);
                mysqli_stmt_bind_param($stmt, "i", $product_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Product deleted successfully!";
                } else {
                    $error = "Error deleting product: " . mysqli_error($link);
                }
                mysqli_stmt_close($stmt);
                break;
        }
    }
}

// Get all products with pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? mysqli_real_escape_string($link, $_GET['search']) : '';
$category_filter = isset($_GET['category']) ? mysqli_real_escape_string($link, $_GET['category']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR name_zh LIKE ? OR sku LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $param_types .= "sss";
}

if (!empty($category_filter)) {
    $where_conditions[] = "category = ?";
    $params[] = $category_filter;
    $param_types .= "s";
}

if ($status_filter === 'active') {
    $where_conditions[] = "is_active = 1";
} elseif ($status_filter === 'inactive') {
    $where_conditions[] = "is_active = 0";
} elseif ($status_filter === 'low_stock') {
    $where_conditions[] = "stock_quantity <= low_stock_threshold";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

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
$sql = "SELECT * FROM products $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$param_types .= "ii";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, $param_types, ...$params);
mysqli_stmt_execute($stmt);
$products_result = mysqli_stmt_get_result($stmt);
$products = mysqli_fetch_all($products_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Get categories for filter
$categories_sql = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category";
$categories_result = mysqli_query($link, $categories_sql);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

// Get product for editing
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_sql = "SELECT * FROM products WHERE id = ?";
    $edit_stmt = mysqli_prepare($link, $edit_sql);
    mysqli_stmt_bind_param($edit_stmt, "i", $edit_id);
    mysqli_stmt_execute($edit_stmt);
    $edit_result = mysqli_stmt_get_result($edit_stmt);
    $edit_product = mysqli_fetch_assoc($edit_result);
    mysqli_stmt_close($edit_stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
        }
        .stock-low {
            color: #dc3545;
            font-weight: bold;
        }
        .stock-out {
            color: #6c757d;
            font-style: italic;
        }
        .featured-badge {
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            color: #000;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8em;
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
                        <a class="nav-link text-white" href="manage_members.php">
                            <i class="fas fa-users"></i> Members
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white active" href="manage_products.php">
                            <i class="fas fa-box"></i> Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="upload_product_image.php">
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
                    <h2><i class="fas fa-box"></i> Manage Products</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                        <i class="fas fa-plus"></i> Add Product
                    </button>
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

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <input type="text" class="form-control" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="category">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo $category_filter === $cat['category'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['category']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="status">
                                    <option value="">All Status</option>
                                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="low_stock" <?php echo $status_filter === 'low_stock' ? 'selected' : ''; ?>>Low Stock</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Products Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Name</th>
                                        <th>SKU</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td>
                                                <img src="../uploads/products/<?php echo $product['sku']; ?>.jpg" 
                                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                                     class="product-image" 
                                                     onerror="this.src='../logo.png'">
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                                    <?php if ($product['is_featured']): ?>
                                                        <span class="featured-badge ms-2">FEATURED</span>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted"><?php echo htmlspecialchars($product['name_zh']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                            <td><?php echo htmlspecialchars($product['category']); ?></td>
                                            <td>
                                                <strong>NT$ <?php echo number_format($product['price'], 2); ?></strong>
                                                <?php if ($product['compare_price']): ?>
                                                    <br><small class="text-muted"><s>NT$ <?php echo number_format($product['compare_price'], 2); ?></s></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($product['stock_quantity'] == 0): ?>
                                                    <span class="stock-out">Out of Stock</span>
                                                <?php elseif ($product['stock_quantity'] <= $product['low_stock_threshold']): ?>
                                                    <span class="stock-low"><?php echo $product['stock_quantity']; ?> (Low)</span>
                                                <?php else: ?>
                                                    <?php echo $product['stock_quantity']; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($product['is_active']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="?edit=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Product">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="upload_product_image.php?product_id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-info" title="Upload Images">
                                                        <i class="fas fa-image"></i>
                                                    </a>
                                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteProduct(<?php echo $product['id']; ?>)" title="Delete Product">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Products pagination">
                                <ul class="pagination justify-content-center">
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_filter); ?>&status=<?php echo urlencode($status_filter); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Product Modal -->
    <div class="modal fade" id="addProductModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_product ? 'update_product' : 'add_product'; ?>">
                        <?php if ($edit_product): ?>
                            <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Product Name (English) *</label>
                                    <input type="text" class="form-control" id="name" name="name" required 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name_zh" class="form-label">Product Name (Chinese)</label>
                                    <input type="text" class="form-control" id="name_zh" name="name_zh" 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['name_zh']) : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sku" class="form-label">SKU *</label>
                                    <input type="text" class="form-control" id="sku" name="sku" required 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['sku']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="brand" class="form-label">Brand</label>
                                    <input type="text" class="form-control" id="brand" name="brand" 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['brand']) : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="price" class="form-label">Price (NT$) *</label>
                                    <input type="number" class="form-control" id="price" name="price" step="0.01" required 
                                           value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="compare_price" class="form-label">Compare Price (NT$)</label>
                                    <input type="number" class="form-control" id="compare_price" name="compare_price" step="0.01" 
                                           value="<?php echo $edit_product ? $edit_product['compare_price'] : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category" class="form-label">Category *</label>
                                    <input type="text" class="form-control" id="category" name="category" required 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['category']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category_zh" class="form-label">Category (Chinese)</label>
                                    <input type="text" class="form-control" id="category_zh" name="category_zh" 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['category_zh']) : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="stock_quantity" class="form-label">Stock Quantity *</label>
                                    <input type="number" class="form-control" id="stock_quantity" name="stock_quantity" required 
                                           value="<?php echo $edit_product ? $edit_product['stock_quantity'] : '0'; ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="low_stock_threshold" class="form-label">Low Stock Threshold</label>
                                    <input type="number" class="form-control" id="low_stock_threshold" name="low_stock_threshold" 
                                           value="<?php echo $edit_product ? $edit_product['low_stock_threshold'] : '5'; ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="weight" class="form-label">Weight (kg)</label>
                                    <input type="number" class="form-control" id="weight" name="weight" step="0.01" 
                                           value="<?php echo $edit_product ? $edit_product['weight'] : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="color" class="form-label">Color</label>
                                    <input type="text" class="form-control" id="color" name="color" 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['color']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="size" class="form-label">Size</label>
                                    <input type="text" class="form-control" id="size" name="size" 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['size']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="material" class="form-label">Material</label>
                                    <input type="text" class="form-control" id="material" name="material" 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['material']) : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description (English)</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="description_zh" class="form-label">Description (Chinese)</label>
                            <textarea class="form-control" id="description_zh" name="description_zh" rows="3"><?php echo $edit_product ? htmlspecialchars($edit_product['description_zh']) : ''; ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                           <?php echo ($edit_product && $edit_product['is_active']) || !$edit_product ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">
                                        Active
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" 
                                           <?php echo ($edit_product && $edit_product['is_featured']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_featured">
                                        Featured
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><?php echo $edit_product ? 'Update Product' : 'Add Product'; ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this product? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="delete_product">
                        <input type="hidden" name="product_id" id="delete_product_id">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteProduct(productId) {
            document.getElementById('delete_product_id').value = productId;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }

        // Show modal if editing
        <?php if ($edit_product): ?>
            document.addEventListener('DOMContentLoaded', function() {
                new bootstrap.Modal(document.getElementById('addProductModal')).show();
            });
        <?php endif; ?>
    </script>
</body>
</html>
