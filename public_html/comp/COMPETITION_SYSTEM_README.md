# Competition System Implementation

This document describes the implementation of a comprehensive BJJ competition management system for the Kaohsiung BJJ Academy website.

## Overview

The competition system allows kids to register for BJJ tournaments, with automatic age division and weight class calculations. Admins can manage competitions, view entries, and track participant status.

## Database Structure

### Tables Created

1. **`competitions`** - Stores tournament information
   - Basic details (name, date, location, description)
   - Registration deadline and max participants
   - Status tracking (upcoming, active, completed, cancelled)

2. **`competition_entries`** - Individual participant registrations
   - Links to user and competition
   - Competition details (birth year, weight, belt, age division, weight class)
   - Status tracking (pending, confirmed, cancelled, withdrawn)
   - Payment status tracking

3. **`competition_categories`** - Age divisions and weight classes
   - Pre-defined categories for each competition
   - Weight limits and participant limits
   - Current participant count tracking

4. **`competition_results`** - Match results (for future use)
   - Stores match outcomes and winners
   - Supports different result types (submission, points, etc.)

## Files Created/Modified

### Database Setup
- `competition_database_setup.sql` - Complete database schema and sample data

### Backend Files
- `competition_handler.php` - Processes registration form submissions
- `get_competitions.php` - API endpoint to fetch available competitions

### Frontend Files
- `competition.php` - Updated registration form with competition selection
- `admin/manage_competitions.php` - Admin interface to create/manage competitions
- `admin/view_competition_entries.php` - View and manage competition entries

## Features

### For Participants
- **Competition Selection**: Browse available tournaments before registration
- **Automatic Calculations**: Age division and weight class determined automatically
- **Real-time Validation**: Form validation and error handling
- **Status Tracking**: View registration confirmation and status

### For Admins
- **Competition Management**: Create, edit, and manage tournaments
- **Entry Management**: View all registrations by category
- **Status Updates**: Change participant registration status
- **Statistics**: Track total entries, confirmations, and payments
- **Category Management**: Automatic creation of age/weight divisions

## Age Divisions & Weight Classes

The system supports 6 age divisions (KID 1-6) with appropriate weight classes:

- **KID 1** (2020-2021): 6 weight classes from ROOSTER to MEDIUM HEAVY+
- **KID 2** (2018-2019): 6 weight classes from ROOSTER to MEDIUM HEAVY+
- **KID 3** (2016-2017): 8 weight classes from ROOSTER to SUPER HEAVY+
- **KID 4** (2014-2015): 9 weight classes from ROOSTER to ULTRA HEAVY+
- **KID 5** (2012-2013): 9 weight classes from ROOSTER to ULTRA HEAVY+
- **KID 6** (2010-2011): 9 weight classes from ROOSTER to ULTRA HEAVY+

## Installation & Setup

### 1. Database Setup
```bash
# Run the database setup script
mysql -u username -p database_name < competition_database_setup.sql
```

### 2. File Permissions
Ensure the following files are accessible:
- `competition.php`
- `competition_handler.php`
- `get_competitions.php`
- `admin/manage_competitions.php`
- `admin/view_competition_entries.php`

### 3. Admin Access
Add a link to `manage_competitions.php` in your admin dashboard.

## Usage Workflow

### Participant Registration
1. User visits `competition.php`
2. Selects a competition from available tournaments
3. Fills in personal details (birth year, weight, belt)
4. System calculates age division and weight class
5. Form submits to `competition_handler.php`
6. Registration is saved to database

### Admin Management
1. Admin creates new competition via `manage_competitions.php`
2. System automatically creates all age/weight categories
3. Admin can view entries via `view_competition_entries.php`
4. Admin can update participant status and track payments

## Security Features

- **Session Validation**: All pages require proper authentication
- **Admin Access Control**: Competition management restricted to admins
- **SQL Injection Prevention**: Prepared statements throughout
- **Input Validation**: Server-side validation of all form data
- **CSRF Protection**: Form tokens and session validation

## API Endpoints

### GET `/get_competitions.php`
Returns available competitions with registration status.

**Response:**
```json
{
  "success": true,
  "competitions": [
    {
      "id": 1,
      "name": "Spring Kids BJJ Tournament 2024",
      "date": "2024-04-15",
      "location": "Kaohsiung BJJ Academy",
      "is_registration_open": true,
      "available_spots": 85
    }
  ]
}
```

### POST `/competition_handler.php`
Processes competition registration.

**Required Fields:**
- `competition_id`
- `birth_year`
- `weight`
- `belt_level`
- `age_division`
- `weight_class`

## Future Enhancements

1. **Payment Integration**: Connect with payment gateways
2. **Bracket Generation**: Automatic tournament bracket creation
3. **Result Tracking**: Match result entry and winner tracking
4. **Email Notifications**: Registration confirmations and updates
5. **Mobile App**: Native mobile application for registration
6. **Analytics Dashboard**: Advanced reporting and statistics

## Troubleshooting

### Common Issues

1. **Database Connection Errors**
   - Verify database credentials in `db_config.php`
   - Ensure MySQL server is running

2. **Permission Denied Errors**
   - Check file permissions for admin pages
   - Verify user has admin role in session

3. **Form Submission Failures**
   - Check browser console for JavaScript errors
   - Verify all required fields are filled
   - Check server error logs

### Debug Mode
Set `error_reporting(E_ALL)` and `ini_set('display_errors', 1)` in development files. Remove these in production.

## Support

For technical support or feature requests, contact the development team or create an issue in the project repository.

---

**Version**: 1.0  
**Last Updated**: January 2024  
**Author**: Development Team
