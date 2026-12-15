# Competition Coach System

A comprehensive system that allows competition coaches to manage their athletes, register them for competitions, and track their progress in BJJ tournaments.

## Overview

The Competition Coach System provides coaches with a dedicated interface to:
- Manage their assigned athletes
- Register athletes for competitions
- View competition details and divisions
- Track athlete registrations and status
- Edit athlete information and competition divisions

## Features

### For Competition Coaches
- **Athlete Management**: View, edit, and manage assigned athletes
- **Competition Registration**: Register athletes for upcoming tournaments
- **Division Management**: View and manage competition divisions
- **Dashboard**: Overview of athletes, competitions, and quick actions
- **Secure Access**: Username/password authentication system

### For Administrators
- **Coach Account Management**: Create and manage competition coach accounts
- **Permission Control**: Set specific permissions for each coach
- **Status Management**: Activate, deactivate, or suspend coach accounts
- **Monitoring**: Track coach activity and athlete assignments

## System Architecture

### Database Tables
1. **`comp_coaches`** - Stores coach account information
2. **`comp_coach_athletes`** - Links coaches with their athletes
3. **`comp_coach_permissions`** - Defines coach permissions
4. **`competitions`** - Tournament information
5. **`competition_entries`** - Individual athlete registrations
6. **`competition_categories`** - Age divisions and weight classes

### File Structure
```
comp_coach/
├── setup_comp_coach_database.sql    # Database setup
├── coach_auth.php                   # Authentication system
├── coach_login.php                  # Login page
├── coach_dashboard.php              # Main dashboard
├── coach_logout.php                 # Logout functionality
├── manage_athletes.php              # Athlete management
├── register_athlete.php             # Athlete registration
├── view_competitions.php            # Competition browsing
└── README.md                        # This file

admin/
└── manage_comp_coaches.php          # Admin interface for coaches
```

## Installation & Setup

### 1. Database Setup
Run the database setup script to create the necessary tables:

```bash
mysql -u username -p database_name < comp_coach/setup_comp_coach_database.sql
```

### 2. File Permissions
Ensure the following directories are writable:
- `uploads/` (for profile pictures and documents)
- `comp_coach/` (for system files)

### 3. Admin Setup
1. Access the admin panel at `/admin/manage_comp_coaches.php`
2. Create competition coach accounts with usernames and passwords
3. Assign appropriate permissions to each coach

## Usage Guide

### For Administrators

#### Creating Coach Accounts
1. Navigate to Admin Dashboard → Competition Coaches
2. Click "Create New Coach"
3. Fill in the required information:
   - Username (for login)
   - Password (minimum 6 characters)
   - Full Name
   - Email (optional)
   - Academy Name (optional)
   - Phone (optional)
4. Click "Create Coach Account"

#### Managing Coach Status
- **Active**: Coach can log in and manage athletes
- **Inactive**: Coach account is temporarily disabled
- **Suspended**: Coach account is permanently disabled

### For Competition Coaches

#### First Login
1. Navigate to `/comp_coach/coach_login.php`
2. Enter username and password provided by admin
3. Access the coach dashboard

#### Managing Athletes
1. **View Athletes**: Dashboard shows all assigned athletes
2. **Add New Athlete**: Use "Register New Athlete" to add athletes
3. **Edit Athlete**: Click edit button on athlete cards
4. **Remove Athlete**: Use remove button (soft delete)

#### Competition Registration
1. **Browse Competitions**: View all available tournaments
2. **Register Athletes**: Select competition and athlete details
3. **Automatic Division Assignment**: System calculates age/weight divisions
4. **Track Status**: Monitor registration and payment status

## Security Features

- **Session Management**: Secure session handling with automatic logout
- **Password Hashing**: Bcrypt password encryption
- **Permission System**: Granular access control for different functions
- **Input Validation**: Server-side validation of all form data
- **SQL Injection Prevention**: Prepared statements throughout

## API Endpoints

### Coach Authentication
- `POST /comp_coach/coach_login.php` - Coach login
- `GET /comp_coach/coach_logout.php` - Coach logout

### Athlete Management
- `GET /comp_coach/manage_athletes.php` - View athletes
- `POST /comp_coach/register_athlete.php` - Register new athlete
- `GET /comp_coach/edit_athlete.php` - Edit athlete information

### Competition Management
- `GET /comp_coach/view_competitions.php` - Browse competitions
- `GET /comp_coach/competition_details.php` - View competition details
- `GET /comp_coach/manage_registrations.php` - Manage registrations

## Age Divisions & Weight Classes

The system supports the standard BJJ age divisions:

- **KID 1** (6-7 years): 6 weight classes
- **KID 2** (8-9 years): 6 weight classes  
- **KID 3** (10-11 years): 8 weight classes
- **KID 4** (12-13 years): 9 weight classes
- **KID 5** (14-15 years): 9 weight classes
- **KID 6** (16-17 years): 9 weight classes

Weight classes range from ROOSTER to ULTRA HEAVY based on age division.

## Customization

### Adding New Permissions
1. Add new permission type to `comp_coach_permissions` table
2. Update `coach_auth.php` with new permission check function
3. Modify relevant pages to use the new permission

### Modifying Age Divisions
1. Update the `determineWeightClass()` function in `register_athlete.php`
2. Modify the weight class arrays for each age division
3. Update database schema if needed

### Styling Changes
- Modify CSS in individual PHP files
- Update Bootstrap classes for different themes
- Customize color schemes and layouts

## Troubleshooting

### Common Issues

1. **Database Connection Errors**
   - Verify database credentials in `../db_config.php`
   - Ensure MySQL server is running
   - Check table existence with setup script

2. **Permission Denied Errors**
   - Verify coach account status is 'active'
   - Check permission settings in database
   - Ensure proper session management

3. **Athlete Registration Failures**
   - Verify all required fields are filled
   - Check age requirements (6-17 years)
   - Ensure competition is open for registration

4. **Login Issues**
   - Verify username/password combination
   - Check coach account status
   - Clear browser cookies and session data

### Debug Mode
Enable error reporting in development:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Log Files
Check server error logs for detailed error information:
- Apache: `/var/log/apache2/error.log`
- Nginx: `/var/log/nginx/error.log`
- PHP: Check `php.ini` error log settings

## Performance Optimization

### Database Indexes
The system includes optimized indexes for:
- Coach username lookups
- Athlete-coach relationships
- Competition entries
- Permission checks

### Caching Recommendations
- Implement Redis/Memcached for session storage
- Cache competition data for better performance
- Use CDN for static assets (CSS, JS, images)

## Future Enhancements

1. **Email Notifications**: Registration confirmations and updates
2. **Mobile App**: Native mobile application for coaches
3. **Advanced Analytics**: Performance tracking and reporting
4. **Payment Integration**: Online payment processing
5. **Bracket Generation**: Automatic tournament bracket creation
6. **Result Tracking**: Match results and winner management
7. **Multi-language Support**: Internationalization features
8. **API Integration**: RESTful API for external applications

## Support & Maintenance

### Regular Maintenance
- Monitor database performance
- Update security patches
- Backup athlete and competition data
- Review access logs for suspicious activity

### Updates
- Keep PHP version updated
- Update Bootstrap and other dependencies
- Test system after any changes
- Maintain backup of working versions

## License & Credits

This system is developed for internal use at BJJ academies. 
For technical support or feature requests, contact the development team.

---

**Version**: 1.0  
**Last Updated**: January 2025  
**Author**: Development Team  
**System**: Competition Coach Management System
