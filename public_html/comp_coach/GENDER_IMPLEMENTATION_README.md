# Gender Implementation for Competition Entries

This document describes the implementation of gender confirmation and editing functionality for competition entries in the BJJ competition system.

## Overview

The system now allows coaches to:
1. View athlete gender information in competition brackets
2. Edit athlete gender information directly from the brackets view
3. Update gender in both the user profile and competition entry simultaneously

## Database Changes

### New Columns Added

1. **users.gender** - ENUM('male', 'female', 'other') DEFAULT NULL
   - Added after the `dob` column
   - Stores the athlete's gender preference

2. **competition_entries.gender** - ENUM('male', 'female', 'other') DEFAULT NULL
   - Added after the `weight_class` column
   - Stores the gender used for this specific competition entry

### Database Setup

Run the SQL script to add the required columns:
```bash
mysql -u username -p database_name < add_gender_columns.sql
```

## Files Modified/Created

### New Files
- `add_gender_columns.sql` - Database schema updates
- `update_gender_handler.php` - Backend handler for gender updates
- `GENDER_IMPLEMENTATION_README.md` - This documentation

### Modified Files
- `view_brackets.php` - Added gender display and editing functionality

## Features

### Gender Display
- Gender information is shown in bracket cards with color-coded badges
- Male: Blue badge
- Female: Pink badge  
- Other: Gray badge
- Unknown: Gray badge (default)

### Gender Editing
- Edit button appears next to each athlete's gender badge
- Clicking opens a modal with gender selection
- Updates are made to both users and competition_entries tables
- Real-time feedback with success/error messages

### Data Synchronization
- Gender changes are synchronized between user profile and competition entry
- Uses database transactions to ensure data consistency
- Logs all gender changes for audit purposes

## User Interface

### Bracket Cards
- Gender is displayed as a colored badge in the bracket information
- Shows alongside belt level, age division, and weight class

### Competitor List
- Each competitor shows their current gender as a badge
- Edit button allows coaches to change gender information
- Hover effects provide visual feedback

### Edit Modal
- Clean, intuitive interface for gender selection
- Shows athlete name for confirmation
- Dropdown with male/female/other options
- Informational text explaining the dual update

## Technical Implementation

### Backend Handler
- `update_gender_handler.php` processes AJAX requests
- Validates input data and user permissions
- Uses database transactions for data integrity
- Returns JSON responses for frontend handling

### Frontend JavaScript
- Modal management with Bootstrap
- AJAX requests for seamless updates
- Loading states and error handling
- Automatic page refresh after successful updates

### Security Features
- Coach authentication required
- Input validation and sanitization
- SQL injection prevention with prepared statements
- Audit logging of all changes

## Usage Instructions

### For Coaches
1. Navigate to the brackets view for a specific competition
2. Click on a bracket card to expand and see competitors
3. Locate the athlete whose gender needs updating
4. Click the edit button (pencil icon) next to their gender badge
5. Select the correct gender from the dropdown
6. Click "Save Changes" to update

### Database Updates
The system automatically:
- Updates the user's gender in the `users` table
- Updates the competition entry gender in `competition_entries` table
- Maintains data consistency between both tables
- Logs the change for administrative review

## Error Handling

### Common Issues
- **Missing gender data**: Shows "Unknown" with gray badge
- **Database errors**: Displays error message and logs details
- **Permission errors**: Redirects to authentication if needed

### Validation
- Gender must be one of: male, female, other
- User ID and competition ID are required
- Coach must have proper authentication

## Future Enhancements

### Potential Improvements
1. **Bulk Updates**: Allow editing multiple athletes at once
2. **Gender History**: Track gender changes over time
3. **Import/Export**: Bulk gender data management
4. **Audit Trail**: Detailed logging of all gender modifications
5. **Gender Statistics**: Reporting on gender distribution in competitions

### Integration Opportunities
1. **Registration Forms**: Pre-populate gender from user profile
2. **Bracket Generation**: Use gender for automatic division creation
3. **Reporting**: Gender-based competition analytics
4. **Notifications**: Alert coaches of gender mismatches

## Troubleshooting

### Database Issues
If gender columns are missing:
```sql
-- Check if columns exist
DESCRIBE users;
DESCRIBE competition_entries;

-- Run the setup script again if needed
source add_gender_columns.sql;
```

### Permission Issues
Ensure the coach has proper authentication:
- Check `coach_auth.php` configuration
- Verify session variables are set
- Confirm database connection permissions

### Display Issues
If gender badges don't show correctly:
- Check browser console for JavaScript errors
- Verify CSS classes are loaded
- Ensure gender data exists in database

## Support

For technical support or questions about this implementation:
1. Check the error logs for detailed information
2. Verify database schema matches requirements
3. Test with sample data to isolate issues
4. Contact system administrator if problems persist
