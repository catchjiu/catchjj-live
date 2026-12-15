# Competitor Settings Feature

## Overview
The Competitor Settings feature allows competitors to update their profile information directly from the competition dashboard. This provides a streamlined way for competitors to manage their personal details without needing to access the main user settings.

## Features

### Profile Information Updates
- **First Name**: Update first name (required)
- **Last Name**: Update last name (required)  
- **Date of Birth**: Update date of birth
- **Belt Color**: Select from predefined belt options (White, Blue, Purple, Brown, Black)

### Profile Picture Management
- Upload new profile pictures
- Support for JPEG, PNG, and GIF formats
- Maximum file size: 5MB
- Automatic file validation and error handling

## File Structure

```
comp/
├── competitor_settings.php          # Main settings page
├── session_middleware.php          # Authentication middleware
└── competitor_dashboard.php        # Dashboard with settings link
```

## Access Control

### Authentication Requirements
- User must be logged in
- User must have competition access (role: competitor, member, or coach)
- Session validation for all AJAX requests

### Session Management
- Uses the existing competition session middleware
- Maintains session state across page loads
- Automatic redirect for unauthorized access

## User Interface

### Navigation
- **Settings Button**: Located in the user profile section of the competitor dashboard
- **Back to Dashboard**: Returns to the main competitor dashboard
- **Logout**: Logs out the user and redirects to login page

### Form Design
- Clean, modern interface using Tailwind CSS
- Responsive design for mobile and desktop
- Form validation with user-friendly error messages
- Success notifications for completed actions

## Technical Implementation

### Database Operations
- Updates the `users` table with new information
- Maintains `updated_at` timestamp for tracking changes
- Secure SQL queries using prepared statements

### File Upload Handling
- Secure file upload with type and size validation
- Unique filename generation to prevent conflicts
- Automatic directory creation if needed
- Error handling for upload failures

### AJAX Communication
- Asynchronous form submission for better user experience
- JSON responses for all AJAX requests
- Proper error handling and user feedback

## Usage Instructions

### For Competitors
1. Log in to the competition system
2. Navigate to the Competitor Dashboard
3. Click the "Settings" button in your profile section
4. Update your information using the forms provided
5. Click "Save Changes" to update your profile
6. Use the file upload to change your profile picture

### For Administrators
- Monitor profile updates through the database
- Profile pictures are stored in `uploads/profile_pictures/`
- All changes are logged with timestamps

## Security Features

### Input Validation
- Server-side validation for all form inputs
- File type and size restrictions
- SQL injection prevention with prepared statements

### Access Control
- Session-based authentication
- Role-based access control
- Automatic redirect for unauthorized users

### File Security
- Restricted file types (images only)
- File size limits
- Secure file naming conventions

## Error Handling

### Common Error Scenarios
- **Authentication Errors**: Redirect to login page
- **Validation Errors**: Display user-friendly error messages
- **Upload Errors**: Clear feedback on file upload issues
- **Database Errors**: Graceful fallback with user notification

### User Feedback
- Success messages for completed actions
- Error messages for failed operations
- Loading states during form submission
- Automatic page refresh after successful updates

## Browser Compatibility

### Supported Browsers
- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)

### Required Features
- JavaScript enabled
- File upload support
- Modern CSS support (Tailwind CSS)

## Future Enhancements

### Potential Improvements
- Image cropping functionality
- Additional profile fields
- Bulk profile updates
- Profile export functionality
- Advanced image compression

### Integration Opportunities
- Competition registration system
- Belt progression tracking
- Performance analytics
- Social media integration

## Troubleshooting

### Common Issues
1. **Settings button not visible**: Check user role and competition access
2. **Upload failures**: Verify file type and size restrictions
3. **Form submission errors**: Check browser console for JavaScript errors
4. **Session timeouts**: Re-login if experiencing authentication issues

### Debug Information
- Check browser developer tools for console errors
- Verify database connection and permissions
- Confirm file upload directory permissions
- Review server error logs for PHP errors

## Support

For technical support or feature requests, please contact the development team or refer to the main system documentation.
