# HTTP 500 Error Troubleshooting Guide - Admin Dashboard

## Problem Description
You're getting HTTP 500 errors when trying to access the admin dashboard on one of your live sites, even though the database connection is working.

## What I've Created to Help

### 1. Debug Dashboard (`admin_dashboard_debug.php`)
This will show you exactly what's failing step by step:
- Database connection status
- Session management
- Admin authentication
- Missing tables/columns
- Specific error messages

### 2. Safe Dashboard (`admin_dashboard_safe.php`)
This version handles missing tables gracefully and won't crash with 500 errors.

## Step-by-Step Troubleshooting

### Step 1: Run the Debug Dashboard
1. Upload `admin_dashboard_debug.php` to your problematic site
2. Access it through: `yoursite.com/admin/admin_dashboard_debug.php`
3. Look for any ✗ marks - these indicate the problems

### Step 2: Check for Missing Tables
The most common cause of 500 errors is missing database tables. Look for:
- `memberships` table
- `bookings` table  
- `payment_history` table
- `message_recipients` table

### Step 3: Check for Missing Columns
Even if tables exist, they might be missing columns:
- `created_at` column in `users` table
- `start_date` and `end_date` in `memberships` table

### Step 4: Check Server Error Logs
Look for specific error messages in:
- **cPanel**: Error Logs section
- **Plesk**: Logs section
- **Direct server**: `/var/log/apache2/error.log` or similar

## Common Causes & Solutions

### 1. Missing Database Tables
**Problem**: Tables referenced in the code don't exist
**Solution**: Import your complete database schema from the working site

```sql
-- Example: Check what tables exist
SHOW TABLES;

-- Example: Check table structure
DESCRIBE users;
DESCRIBE memberships;
```

### 2. Missing Columns
**Problem**: Tables exist but are missing required columns
**Solution**: Add missing columns or run migration scripts

```sql
-- Example: Add missing created_at column
ALTER TABLE users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- Example: Add missing date columns to memberships
ALTER TABLE memberships ADD COLUMN start_date DATE;
ALTER TABLE memberships ADD COLUMN end_date DATE;
```

### 3. Database Schema Differences
**Problem**: The two sites have different database structures
**Solution**: Compare and synchronize the database schemas

### 4. PHP Version Differences
**Problem**: Different PHP versions on different servers
**Solution**: Check PHP version compatibility

```php
<?php
echo "PHP Version: " . phpversion();
?>
```

### 5. File Permission Issues
**Problem**: PHP files can't be read or executed
**Solution**: Set proper file permissions (usually 644 for .php files)

## Quick Fixes to Try

### Fix 1: Use the Safe Dashboard
Replace your current `admin_dashboard.php` with `admin_dashboard_safe.php` temporarily to get the admin panel working.

### Fix 2: Comment Out Problematic Code
In your current `admin_dashboard.php`, comment out sections that reference missing tables:

```php
// Comment out problematic queries temporarily
/*
$active_memberships_sql = "SELECT COUNT(DISTINCT user_id) AS active_memberships FROM active_memberships WHERE end_date >= CURDATE()";
$active_memberships_result = mysqli_query($link, $active_memberships_sql);
$active_memberships = mysqli_fetch_assoc($active_memberships_result)['active_memberships'];
*/
$active_memberships = 0; // Set default value
```

### Fix 3: Add Error Handling
Wrap database queries in try-catch blocks:

```php
try {
    $result = mysqli_query($link, $sql);
    if ($result) {
        $data = mysqli_fetch_assoc($result);
        $value = $data['column_name'] ?? 0;
    } else {
        $value = 0; // Default value if query fails
    }
} catch (Exception $e) {
    $value = 0; // Default value if exception occurs
    error_log("Query failed: " . $e->getMessage());
}
```

## Database Synchronization

### Option 1: Export/Import Complete Database
1. Export database from working site
2. Import to problematic site
3. Update database credentials in `db_config.php`

### Option 2: Run Migration Scripts
Create and run SQL scripts to add missing tables/columns:

```sql
-- Example migration script
CREATE TABLE IF NOT EXISTS memberships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    start_date DATE,
    end_date DATE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Add missing columns
ALTER TABLE users ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
```

## Testing Steps

1. **Test Database Connection**: Run `test_db_connection.php`
2. **Test Admin Auth**: Run `admin_dashboard_debug.php`
3. **Check Error Logs**: Look for specific error messages
4. **Compare Schemas**: Check what tables/columns exist on both sites

## Emergency Workaround

If you need admin access immediately:
1. Use `admin_dashboard_safe.php` instead of the regular dashboard
2. This will show basic stats and navigation without crashing
3. Fix the underlying issues gradually

## Need More Help?

If you're still stuck:
1. Run the debug dashboard and share the output
2. Check your server's error logs
3. Compare the database structure between your two sites
4. Consider using the safe dashboard as a temporary solution

## Files to Use

- `admin_dashboard_debug.php` - Find the exact problem
- `admin_dashboard_safe.php` - Working admin panel (temporary fix)
- `test_db_connection.php` - Verify database connectivity
- This troubleshooting guide
