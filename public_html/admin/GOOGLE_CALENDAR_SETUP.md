# Google Calendar Sync Setup Guide

This guide will help you set up Google Calendar API integration to sync membership expiry dates.

## Step 1: Create a Google Cloud Project

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Click "Select a project" → "New Project"
3. Enter project name: "Catch Jiu Jitsu Calendar Sync"
4. Click "Create"

## Step 2: Enable Google Calendar API

1. In your project, go to "APIs & Services" → "Library"
2. Search for "Google Calendar API"
3. Click on it and press "Enable"

## Step 3: Create OAuth 2.0 Credentials

1. Go to "APIs & Services" → "Credentials"
2. Click "Create Credentials" → "OAuth client ID"
3. If prompted, configure the OAuth consent screen:
   - User Type: External (or Internal if using Google Workspace)
   - App name: "Catch Jiu Jitsu Calendar Sync"
   - User support email: Your email
   - Developer contact: Your email
   - Click "Save and Continue"
   - Add scopes: `https://www.googleapis.com/auth/calendar`
   - Click "Save and Continue"
   - Add test users (your Google account)
   - Click "Save and Continue"
   - Review and go back to dashboard

4. Create OAuth Client ID:
   - Application type: "Web application"
   - Name: "Calendar Sync Web Client"
   - Authorized redirect URIs: 
     ```
     https://yourdomain.com/admin/calendar_sync_callback.php
     ```
     (Replace with your actual domain)
   - Click "Create"

5. **Copy the Client ID and Client Secret** - you'll need these in the next step

## Step 4: Configure the PHP Files

1. Open `admin/calendar_sync.php`
2. Find these lines near the top:
   ```php
   define('GOOGLE_CLIENT_ID', 'YOUR_CLIENT_ID_HERE');
   define('GOOGLE_CLIENT_SECRET', 'YOUR_CLIENT_SECRET_HERE');
   ```
3. Replace with your actual credentials:
   ```php
   define('GOOGLE_CLIENT_ID', 'your-actual-client-id.apps.googleusercontent.com');
   define('GOOGLE_CLIENT_SECRET', 'your-actual-client-secret');
   ```

4. Do the same for:
   - `admin/calendar_sync_auth.php`
   - `admin/calendar_sync_callback.php`

## Step 5: Update Redirect URI

Make sure the redirect URI in all three files matches exactly what you entered in Google Cloud Console:

```php
define('GOOGLE_REDIRECT_URI', 'https://yourdomain.com/admin/calendar_sync_callback.php');
```

## Step 6: Test the Integration

1. Navigate to `admin/calendar_sync.php`
2. Click "Connect Google Calendar"
3. Sign in with your Google account
4. Grant permissions
5. You should be redirected back and see "Connected to Google Calendar"
6. Click "Sync to Calendar" to create events

## How It Works

- **Each membership expiry date** creates a calendar event
- **Event title**: "Membership Expires: [Member Name]"
- **Event date**: The membership expiry date
- **Reminders**: Email and popup 1 day before expiry
- **Event description**: Includes membership type, email, and ID

## Security Notes

- Store credentials securely (consider using environment variables)
- The access token is stored in the session (temporary)
- Refresh tokens allow re-authentication without user interaction
- Consider implementing token refresh logic for long-term use

## Troubleshooting

### "Redirect URI mismatch" error
- Ensure the redirect URI in Google Cloud Console matches exactly
- Check for trailing slashes, http vs https, etc.

### "Access denied" error
- Make sure you added your email as a test user in OAuth consent screen
- Check that the Calendar API is enabled

### Events not appearing
- Check PHP error logs
- Verify the access token is valid
- Ensure the calendar API scope is correct

## Optional: Token Refresh

For production use, you may want to implement token refresh to avoid re-authentication. Add this to `calendar_sync.php`:

```php
// Check if token needs refresh
if (isset($_SESSION['google_refresh_token']) && isset($_SESSION['token_expires_at'])) {
    if (time() >= $_SESSION['token_expires_at']) {
        // Refresh token logic here
    }
}
```

