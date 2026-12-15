<?php
require_once "db_config.php";

echo "<h2>Setting up Online Store Database...</h2>";

// Read and execute the store database setup SQL
$sql_file = 'store_database_setup.sql';
if (file_exists($sql_file)) {
    $sql = file_get_contents($sql_file);
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    $success_count = 0;
    $error_count = 0;
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            if (mysqli_query($link, $statement)) {
                $success_count++;
                echo "<p style='color: green;'>✓ Executed: " . substr($statement, 0, 50) . "...</p>";
            } else {
                $error_count++;
                echo "<p style='color: red;'>✗ Error: " . mysqli_error($link) . "</p>";
                echo "<p style='color: red;'>Statement: " . substr($statement, 0, 100) . "...</p>";
            }
        }
    }
    
    echo "<h3>Setup Complete!</h3>";
    echo "<p>Successfully executed: $success_count statements</p>";
    echo "<p>Errors: $error_count statements</p>";
    
    if ($error_count == 0) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>Store Setup Complete! 🎉</h4>";
        echo "<p>Your online store is now ready. Here's what you can do:</p>";
        echo "<ul>";
        echo "<li><a href='admin/manage_products.php' target='_blank'>Manage Products</a> - Add, edit, and delete products</li>";
        echo "<li><a href='admin/manage_orders.php' target='_blank'>Manage Orders</a> - View and manage customer orders</li>";
        echo "<li><a href='store.php' target='_blank'>View Store</a> - See your store frontend</li>";
        echo "<li><a href='admin/admin_dashboard.php' target='_blank'>Admin Dashboard</a> - Access the admin panel</li>";
        echo "</ul>";
        echo "<p><strong>Sample products have been added to get you started!</strong></p>";
        echo "</div>";
    }
} else {
    echo "<p style='color: red;'>Error: store_database_setup.sql file not found!</p>";
}

// Test store functionality
echo "<h3>Testing Store Functionality...</h3>";

// Test products table
$test_products = mysqli_query($link, "SELECT COUNT(*) as count FROM products");
if ($test_products) {
    $count = mysqli_fetch_assoc($test_products)['count'];
    echo "<p style='color: green;'>✓ Products table: $count products found</p>";
} else {
    echo "<p style='color: red;'>✗ Products table: Error</p>";
}

// Test orders table
$test_orders = mysqli_query($link, "SELECT COUNT(*) as count FROM orders");
if ($test_orders) {
    $count = mysqli_fetch_assoc($test_orders)['count'];
    echo "<p style='color: green;'>✓ Orders table: $count orders found</p>";
} else {
    echo "<p style='color: red;'>✗ Orders table: Error</p>";
}

// Test store settings
$test_settings = mysqli_query($link, "SELECT COUNT(*) as count FROM store_settings");
if ($test_settings) {
    $count = mysqli_fetch_assoc($test_settings)['count'];
    echo "<p style='color: green;'>✓ Store settings: $count settings found</p>";
} else {
    echo "<p style='color: red;'>✗ Store settings: Error</p>";
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Access the admin panel to add your products</li>";
echo "<li>Customize store settings in the admin panel</li>";
echo "<li>Test the store by adding items to cart and placing an order</li>";
echo "<li>Upload product images to the uploads/products/ directory</li>";
echo "</ol>";

echo "<p><strong>Note:</strong> Make sure to delete this setup file after running it for security reasons.</p>";
?>
