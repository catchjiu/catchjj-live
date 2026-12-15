# Automatic Overdue Membership Update - Setup Guide

## Overview
This system automatically changes expired "paid" memberships to "overdue" status when their expiry date is reached.

## Implementation

### 1. Automatic Update on Page Load
The `billing_premium.php` page now automatically updates expired paid memberships to overdue when the page loads. This ensures the status is always current when viewing the billing page.

### 2. Standalone Script (for Cron Jobs)
A standalone script `admin/auto_update_overdue.php` is available for scheduled execution.

## Setting Up a Cron Job (Recommended)

For automatic daily updates, set up a cron job to run the script once per day.

### Option 1: Using cPanel Cron Jobs
1. Log into cPanel
2. Navigate to "Cron Jobs"
3. Add a new cron job with:
   - **Minute**: 0
   - **Hour**: 2 (2 AM)
   - **Day**: *
   - **Month**: *
   - **Weekday**: *
   - **Command**: 
     ```bash
     /usr/bin/php /path/to/your/site/admin/auto_update_overdue.php
     ```

### Option 2: Using Command Line (Linux/Unix)
Add to crontab:
```bash
crontab -e
```

Add this line (runs daily at 2 AM):
```
0 2 * * * /usr/bin/php /path/to/your/site/admin/auto_update_overdue.php >> /var/log/overdue_update.log 2>&1
```

### Option 3: Using Windows Task Scheduler
1. Open Task Scheduler
2. Create Basic Task
3. Set trigger to "Daily" at 2:00 AM
4. Action: Start a program
5. Program: `C:\path\to\php.exe`
6. Arguments: `C:\path\to\your\site\admin\auto_update_overdue.php`

## Manual Execution

You can also run the script manually:

### Via Browser:
```
https://yoursite.com/admin/auto_update_overdue.php?api=1
```

### Via Command Line:
```bash
php admin/auto_update_overdue.php
```

## What It Does

1. **Finds expired paid memberships**: Locates all memberships where:
   - `end_date < CURDATE()` (expired)
   - `payment_status = 'paid'`

2. **Updates to overdue**: Changes `payment_status` from 'paid' to 'overdue'

3. **Updates user status**: Also updates the user's `payment_status` to 'overdue' for consistency

## Testing

To test the script:
1. Create a test membership with `end_date` in the past and `payment_status = 'paid'`
2. Run the script manually
3. Verify the membership status changed to 'overdue'

## Notes

- The script uses database transactions for safety
- Updates are logged to PHP error log
- The script is idempotent (safe to run multiple times)
- Only updates memberships that are currently 'paid' to avoid overwriting other statuses

