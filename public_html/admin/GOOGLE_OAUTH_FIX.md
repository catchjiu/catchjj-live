# Fix: "Access blocked" Error - Google OAuth

## Problem
You're seeing: "Access blocked: catchjj.com has not completed the Google verification process"

This happens because your OAuth app is in "Testing" mode and your email isn't added as a test user.

## Solution: Add Test Users

### Step 1: Go to OAuth Consent Screen
1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Select your project: "Catch Jiu Jitsu Calendar Sync"
3. Navigate to **"APIs & Services"** → **"OAuth consent screen"**

### Step 2: Add Test Users
1. Scroll down to the **"Test users"** section
2. Click **"+ ADD USERS"**
3. Add your email address: `catchjiujitsu@gmail.com`
4. Click **"ADD"**
5. Click **"SAVE"** at the bottom of the page

### Step 3: Try Again
1. Go back to `admin/calendar_sync.php`
2. Click "Connect Google Calendar" again
3. You should now be able to sign in

## Alternative: Publish the App (For Production)

If you want to allow any user to access it (not just test users):

1. In **"OAuth consent screen"**, scroll to the bottom
2. Click **"PUBLISH APP"**
3. Note: This may require app verification if you're using sensitive scopes
4. For internal use, adding test users is usually sufficient

## Quick Fix Checklist

- [ ] Go to Google Cloud Console
- [ ] Navigate to OAuth consent screen
- [ ] Add `catchjiujitsu@gmail.com` as a test user
- [ ] Save changes
- [ ] Try connecting again

