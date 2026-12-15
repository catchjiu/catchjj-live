<?php
/*
 * Database Health Check Script
 * 
 * This script performs a comprehensive check of your database configuration
 * and connection to identify any issues.
 */

echo "<h1>Database Health Check</h1>";
echo "<style>
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .warning { color: orange; font-weight: bold; }
    .info { color: blue; }
    .section { margin: 20px 0; padding: 10px; border: 1px solid #ccc; }
</style>";

// =========================================================================
// 1. CHECK IF DB_CONFIG.PHP EXISTS AND IS READABLE
// =========================================================================
echo "<div class='section'>";
echo "<h2>1. Configuration File Check</h2>";

if (file_exists('db_config.php')) {
    echo "<p class='success'>✅ db_config.php file exists</p>";
    
    if (is_readable('db_config.php')) {
        echo "<p class='success'>✅ db_config.php file is readable</p>";
    } else {
        echo "<p class='error'>❌ db_config.php file is not readable</p>";
    }
} else {
    echo "<p class='error'>❌ db_config.php file not found</p>";
    exit;
}
echo "</div>";

// =========================================================================
// 2. LOAD DATABASE CONFIGURATION
// =========================================================================
echo "<div class='section'>";
echo "<h2>2. Configuration Loading</h2>";

try {
    require_once 'db_config.php';
    echo "<p class='success'>✅ Database configuration loaded successfully</p>";
    
    // Check if constants are defined
    $constants = ['DB_SERVER', 'DB_USERNAME', 'DB_PASSWORD', 'DB_NAME'];
    foreach ($constants as $constant) {
        if (defined($constant)) {
            echo "<p class='success'>✅ {$constant} is defined: " . ($constant === 'DB_PASSWORD' ? '***HIDDEN***' : constant($constant)) . "</p>";
        } else {
            echo "<p class='error'>❌ {$constant} is not defined</p>";
        }
    }
    
    // Check if variables are set
    $variables = ['host', 'username', 'password', 'dbname'];
    foreach ($variables as $variable) {
        if (isset($$variable)) {
            echo "<p class='success'>✅ \${$variable} is set: " . ($variable === 'password' ? '***HIDDEN***' : $$variable) . "</p>";
        } else {
            echo "<p class='error'>❌ \${$variable} is not set</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error loading configuration: " . $e->getMessage() . "</p>";
    exit;
} catch (Error $e) {
    echo "<p class='error'>❌ Fatal error loading configuration: " . $e->getMessage() . "</p>";
    exit;
}
echo "</div>";

// =========================================================================
// 3. DATABASE CONNECTION TEST
// =========================================================================
echo "<div class='section'>";
echo "<h2>3. Database Connection Test</h2>";

if (isset($link) && $link) {
    echo "<p class='success'>✅ Database connection variable \$link is set</p>";
    
    // Test connection status
    if (mysqli_ping($link)) {
        echo "<p class='success'>✅ Database connection is alive and responsive</p>";
    } else {
        echo "<p class='error'>❌ Database connection is not responsive</p>";
    }
    
    // Get connection info
    $host_info = mysqli_get_host_info($link);
    $server_info = mysqli_get_server_info($link);
    $client_info = mysqli_get_client_info();
    
    echo "<p class='info'>Host info: {$host_info}</p>";
    echo "<p class='info'>Server version: {$server_info}</p>";
    echo "<p class='info'>Client version: {$client_info}</p>";
    
} else {
    echo "<p class='error'>❌ Database connection variable \$link is not set or invalid</p>";
    exit;
}
echo "</div>";

// =========================================================================
// 4. CHARACTER SET AND COLLATION TEST
// =========================================================================
echo "<div class='section'>";
echo "<h2>4. Character Set and Collation Test</h2>";

$charset = mysqli_character_set_name($link);
$collation = mysqli_query($link, "SELECT @@collation_connection as collation") ? 
             mysqli_fetch_assoc(mysqli_query($link, "SELECT @@collation_connection as collation"))['collation'] : 'Unknown';

echo "<p class='info'>Current character set: {$charset}</p>";
echo "<p class='info'>Current collation: {$collation}</p>";

if ($charset === 'utf8mb4') {
    echo "<p class='success'>✅ Character set is correctly set to utf8mb4</p>";
} else {
    echo "<p class='warning'>⚠️ Character set is {$charset}, expected utf8mb4</p>";
}

if (strpos($collation, 'utf8mb4') === 0) {
    echo "<p class='success'>✅ Collation is correctly set to utf8mb4</p>";
} else {
    echo "<p class='warning'>⚠️ Collation is {$collation}, expected utf8mb4</p>";
}
echo "</div>";

// =========================================================================
// 5. BASIC QUERY TEST
// =========================================================================
echo "<div class='section'>";
echo "<h2>5. Basic Query Test</h2>";

$test_query = "SELECT 1 as test_value, NOW() as current_time, VERSION() as mysql_version";
$result = mysqli_query($link, $test_query);

if ($result) {
    echo "<p class='success'>✅ Basic query executed successfully</p>";
    
    $row = mysqli_fetch_assoc($result);
    echo "<p class='info'>Test value: {$row['test_value']}</p>";
    echo "<p class='info'>Current time: {$row['current_time']}</p>";
    echo "<p class='info'>MySQL version: {$row['mysql_version']}</p>";
    
    mysqli_free_result($result);
} else {
    echo "<p class='error'>❌ Basic query failed: " . mysqli_error($link) . "</p>";
}
echo "</div>";

// =========================================================================
// 6. DATABASE SELECTION TEST
// =========================================================================
echo "<div class='section'>";
echo "<h2>6. Database Selection Test</h2>";

if (mysqli_select_db($link, DB_NAME)) {
    echo "<p class='success'>✅ Successfully selected database: " . DB_NAME . "</p>";
    
    // Check if database exists and get its size
    $db_info = mysqli_query($link, "SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME 
                                   FROM INFORMATION_SCHEMA.SCHEMATA 
                                   WHERE SCHEMA_NAME = '" . mysqli_real_escape_string($link, DB_NAME) . "'");
    
    if ($db_info && mysqli_num_rows($db_info) > 0) {
        $db_data = mysqli_fetch_assoc($db_info);
        echo "<p class='info'>Database character set: {$db_data['DEFAULT_CHARACTER_SET_NAME']}</p>";
        echo "<p class='info'>Database collation: {$db_data['DEFAULT_COLLATION_NAME']}</p>";
        mysqli_free_result($db_info);
    }
    
} else {
    echo "<p class='error'>❌ Failed to select database: " . mysqli_error($link) . "</p>";
}
echo "</div>";

// =========================================================================
// 7. TABLE STRUCTURE CHECK
// =========================================================================
echo "<div class='section'>";
echo "<h2>7. Table Structure Check</h2>";

$tables_query = "SHOW TABLES";
$tables_result = mysqli_query($link, $tables_query);

if ($tables_result) {
    $table_count = mysqli_num_rows($tables_result);
    echo "<p class='success'>✅ Found {$table_count} tables in database</p>";
    
    if ($table_count > 0) {
        echo "<p class='info'>Tables found:</p><ul>";
        while ($table = mysqli_fetch_array($tables_result)) {
            echo "<li>{$table[0]}</li>";
        }
        echo "</ul>";
    }
    
    mysqli_free_result($tables_result);
} else {
    echo "<p class='error'>❌ Failed to get table list: " . mysqli_error($link) . "</p>";
}
echo "</div>";

// =========================================================================
// 8. CONNECTION CLEANUP
// =========================================================================
echo "<div class='section'>";
echo "<h2>8. Connection Cleanup</h2>";

if (mysqli_close($link)) {
    echo "<p class='success'>✅ Database connection closed successfully</p>";
} else {
    echo "<p class='error'>❌ Failed to close database connection</p>";
}
echo "</div>";

// =========================================================================
// SUMMARY
// =========================================================================
echo "<div class='section'>";
echo "<h2>Health Check Summary</h2>";
echo "<p class='info'>Database health check completed. Review the results above for any issues.</p>";
echo "<p class='info'>If you see any errors or warnings, they may indicate configuration problems that need to be addressed.</p>";
echo "</div>";

?>

