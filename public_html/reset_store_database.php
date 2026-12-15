<?php
require_once "db_config.php";

echo "<h2>Resetting Store Database...</h2>";

// List of tables to drop (in reverse order to handle foreign keys)
$tables_to_drop = [
    'coupon_usage',
    'coupons', 
    'order_items',
    'orders',
    'shopping_cart',
    'product_images',
    'products',
    'product_categories',
    'store_settings'
];

$success_count = 0;
$error_count = 0;

// Drop existing tables
foreach ($tables_to_drop as $table) {
    $drop_sql = "DROP TABLE IF EXISTS `$table`";
    if (mysqli_query($link, $drop_sql)) {
        $success_count++;
        echo "<p style='color: green;'>✓ Dropped table: $table</p>";
    } else {
        $error_count++;
        echo "<p style='color: red;'>✗ Error dropping $table: " . mysqli_error($link) . "</p>";
    }
}

echo "<hr>";
echo "<h3>Now creating fresh tables...</h3>";

// Read and execute the store database setup SQL
$sql_file = 'store_database_setup.sql';
if (file_exists($sql_file)) {
    $sql = file_get_contents($sql_file);
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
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
    
    echo "<h3>Reset Complete!</h3>";
    echo "<p>Successfully executed: $success_count statements</p>";
    echo "<p>Errors: $error_count statements</p>";
    
    if ($error_count == 0) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>Store Database Reset Complete! 🎉</h4>";
        echo "<p>All store tables have been recreated with fresh data.</p>";
        echo "<ul>";
        echo "<li><a href='admin/manage_products.php' target='_blank'>Manage Products</a> - Add, edit, and delete products</li>";
        echo "<li><a href='admin/manage_orders.php' target='_blank'>Manage Orders</a> - View and manage customer orders</li>";
        echo "<li><a href='store.php' target='_blank'>View Store</a> - See your store frontend</li>";
        echo "</ul>";
        echo "</div>";
    }
} else {
    echo "<p style='color: red;'>Error: store_database_setup.sql file not found!</p>";
}
?>
