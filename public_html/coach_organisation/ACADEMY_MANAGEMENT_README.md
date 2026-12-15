# Enhanced Academy Management System

## Overview
The Enhanced Academy Management System has been added to the Coach Organization dashboard, providing comprehensive tools for managing competition academies, including adding new academies, uploading logos, and controlling academy status.

## Features

### 1. Add New Academies
- **Form-based addition**: Simple form to add new academy names
- **Description field**: Optional description for internal reference
- **Duplicate prevention**: Automatic check for existing academy names
- **Auto-activation**: New academies are automatically set to active

### 2. Academy Management
- **Status control**: Toggle academies between active/inactive
- **Logo management**: Upload and replace academy logos
- **Delete functionality**: Remove academies (only if no users are associated)
- **Visual display**: Grid layout showing all academies with their logos

### 3. Logo Management
- **File support**: JPEG, PNG, GIF formats
- **Size limits**: Maximum 5MB file size
- **Auto-naming**: Automatic filename generation based on academy name
- **Replacement**: Upload new logos to replace existing ones

### 4. Statistics Dashboard
- **Total academies**: Count of all academies in the system
- **Active academies**: Number of currently active academies
- **Logo coverage**: Count of academies with uploaded logos

## File Structure

```
coach_organisation/
├── manage_academies.php           # Main academy management interface
├── add_description_field.sql      # Database update script
└── ACADEMY_MANAGEMENT_README.md  # This documentation file
```

## Installation

### Step 1: Database Update
Run the SQL script to add the description field:
```sql
source coach_organisation/add_description_field.sql;
```

### Step 2: Access the System
Navigate to the Coach Organization dashboard and click on "Manage Academies" or access directly at:
```
/coach_organisation/manage_academies.php
```

## Usage Instructions

### Adding New Academies
1. Navigate to the Academy Management page
2. Fill in the "Add New Academy" form
3. Provide a unique academy name
4. Optionally add a description
5. Click "Add Academy"

### Managing Existing Academies
1. **Upload Logo**: Use the file upload form for each academy
2. **Toggle Status**: Click the status button to activate/deactivate
3. **Delete Academy**: Use the delete button (only available if no users are associated)

### Logo Requirements
- **Formats**: JPEG, PNG, GIF
- **Size**: Maximum 5MB
- **Dimensions**: Recommended 200x200 pixels or larger
- **Naming**: Automatically generated based on academy name

## Access Points

### Primary Access
- **Coach Organization Dashboard**: Main feature card and quick action button
- **Direct URL**: `/coach_organisation/manage_academies.php`

### Secondary Access
- **Comp Coach Dashboard**: Quick action button in the dashboard
- **Admin Dashboard**: Available through the coach organization system

## Security Features

### Authentication
- Requires admin-level access
- Session-based authentication
- Proper permission checking

### Data Validation
- SQL injection prevention with prepared statements
- File type and size validation
- Duplicate name checking

### User Protection
- Cannot delete academies with associated users
- Safe deletion with confirmation prompts
- Status toggle instead of deletion when users exist

## Database Schema

### Academies Table Structure
```sql
CREATE TABLE academies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    logo_url VARCHAR(500),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### New Fields Added
- **description**: TEXT field for academy descriptions
- **All existing fields preserved**: name, logo_url, is_active, timestamps

## Integration Points

### Coach Organization System
- Integrated into the main dashboard
- Available through quick actions
- Consistent with existing design patterns

### Competition System
- Academies are used in competition registration
- Logo display in competitor dashboards
- Academy-based athlete grouping

### Admin System
- Accessible through admin authentication
- Consistent with admin interface patterns
- Integrated navigation

## Future Enhancements

### Potential Improvements
1. **Bulk Operations**
   - Bulk academy import/export
   - Batch logo uploads
   - Mass status changes

2. **Advanced Features**
   - Academy hierarchy management
   - Geographic organization
   - Performance statistics

3. **User Experience**
   - Drag-and-drop logo uploads
   - Image cropping and editing
   - Advanced search and filtering

## Troubleshooting

### Common Issues
1. **Logo Upload Fails**
   - Check file size (max 5MB)
   - Verify file format (JPEG, PNG, GIF)
   - Ensure upload directory permissions

2. **Cannot Delete Academy**
   - Academy has associated users
   - Use deactivation instead of deletion

3. **Database Errors**
   - Run the database update script
   - Check database connection
   - Verify table structure

### Support
For technical support or feature requests, contact the system administrator or refer to the main system documentation.
