# Competition System (comp/ folder)

This folder contains all competitor-related functionality for the Catch Jiu Jitsu competition system.

## Files Overview

### Core Files
- **`competition.php`** - Main competition signup page for competitors
- **`competitor_dashboard.php`** - Dashboard for competitors to view their entries and switch divisions
- **`signup.html`** - Competitor registration form
- **`signup_handler.php`** - Backend handler for competitor registration
- **`verification_sent.html`** - Confirmation page after competitor signup

### Session Management
- **`session_middleware.php`** - Restricts access to competitors only, redirects non-competitors

## Access Control

### Competitor-Only Access
- All files in this folder (except signup pages) require competitor authentication
- Non-competitors are redirected to the main dashboard with a message
- Regular members cannot access competition features

### Session Validation
- Uses `requireCompetitionAccess()` function
- Checks for `$_SESSION['role']` in `['competitor', 'member', 'coach']`
- Automatically redirects unauthorized users

## User Registration Flow

### 1. Competitor Signup
- Users visit `comp/signup.html`
- Fill out competitor-specific registration form
- Account is created with `role = 'competitor'`
- Verification email is sent

### 2. Account Verification
- User clicks verification link in email
- Account is activated
- Admin completes profile setup via admin panel

### 3. Access to Competition Features
- Verified competitors can access all competition features
- Use `comp/competitor_dashboard.php` for competition management

## Database Changes Required

### Add Competitor Role
Run the SQL script to add the 'competitor' role:
```sql
ALTER TABLE users 
MODIFY COLUMN role ENUM('member', 'coach', 'admin', 'parent', 'competitor') DEFAULT 'member';
```

## Navigation Integration

### Main Dashboard
- Competitions tab links to `comp/competitor_dashboard.php`
- Available to all users for navigation

### Access Restrictions
- Competitors: Full access to comp folder
- Regular members: Redirected with message when accessing comp folder
- Admins: Can manage competitions via admin panel

## Security Features

### Session Validation
- Automatic role checking on all competitor pages
- AJAX request validation for competitors
- Secure redirects for unauthorized access

### Form Protection
- reCAPTCHA integration
- CSRF protection via session validation
- Input sanitization and validation

## Language Support

### Bilingual Interface
- English and Chinese language support
- Dynamic language switching
- Localized form labels and messages

## File Paths

### Relative Paths
- All includes use `../` to reference parent directory
- Logo and images reference root directory
- Session middleware is local to comp folder

### Cross-Reference Links
- Login/logout redirects to root directory
- Admin panel links use absolute paths
- Competition dashboard accessible from main navigation
