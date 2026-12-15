# Database Configuration Setup

This project now includes separate database configuration files for different environments.

## Files Created

### 1. `db_config_local.php`
- **Purpose**: Local development environment configuration
- **Database**: `catch_jiu_jitsu_local` (you can change this)
- **Default credentials**: 
  - Server: `localhost`
  - Username: `root`
  - Password: `root` (typical MAMP/XAMPP default)
- **Features**: 
  - Error display enabled for debugging
  - Verbose error logging
  - UTF8MB4 character set support

### 2. `db_config_switcher.php`
- **Purpose**: Easy switching between environments
- **Usage**: Change the `$environment` variable to switch configs
- **Options**: `'local'` or `'production'`

### 3. `db_config.php` (existing)
- **Purpose**: Production environment configuration
- **Keep this file for your live server**

## Setup Instructions

### For Local Development:

1. **Create your local database:**
   ```sql
   CREATE DATABASE catch_jiu_jitsu_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. **Update credentials in `db_config_local.php` if needed:**
   - If your MAMP/XAMPP uses different credentials, update the constants
   - If you want a different database name, change `DB_NAME`

3. **Import your database structure:**
   - Use your existing SQL files to set up the local database
   - Example: `database_setup.sql`, `competition_database_setup.sql`, etc.

### For Easy Environment Switching:

1. **Use the switcher file:**
   ```php
   // Instead of including db_config.php directly
   require_once 'db_config_switcher.php';
   ```

2. **Change environment:**
   ```php
   // In db_config_switcher.php, change this line:
   $environment = 'local';  // or 'production'
   ```

## Usage Examples

### Method 1: Direct Include (Recommended for specific environments)
```php
// For local development
require_once 'db_config_local.php';

// For production
require_once 'db_config.php';
```

### Method 2: Using the Switcher (Recommended for flexibility)
```php
// This will load the appropriate config based on $environment setting
require_once 'db_config_switcher.php';

// Check current environment
if (isLocalEnvironment()) {
    echo "Running locally";
} else {
    echo "Running in production";
}
```

## MAMP/XAMPP Specific Notes

### MAMP Default Settings:
- Username: `root`
- Password: `root`
- Port: `8889` (if not default)

### XAMPP Default Settings:
- Username: `root`
- Password: `` (empty)
- Port: `3306` (default)

### If using non-standard port:
```php
define('DB_SERVER', 'localhost:8889'); // For MAMP
```

## Security Notes

- **Never commit production credentials to version control**
- **Use `.gitignore` to exclude sensitive config files if needed**
- **The local config file is safe to commit as it contains no sensitive data**

## Troubleshooting

### Connection Issues:
1. Check if MySQL is running in MAMP/XAMPP
2. Verify database name exists
3. Check username/password
4. Ensure correct port (if not default)

### Character Set Issues:
- The config files automatically set UTF8MB4
- Make sure your database is created with UTF8MB4 support

### File Not Found Errors:
- Ensure all config files are in the same directory
- Check file permissions

