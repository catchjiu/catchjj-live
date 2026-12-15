# Enable Google Calendar API

## Issue
You're getting this error:
```
Google Calendar API has not been used in project 922156120830 before or it is disabled.
```

## Solution

### Step 1: Go to Google Cloud Console
1. Visit: https://console.cloud.google.com/
2. Make sure you're in the correct project (project ID: 922156120830)

### Step 2: Enable Google Calendar API
1. Go to **"APIs & Services"** → **"Library"**
2. Search for **"Google Calendar API"**
3. Click on **"Google Calendar API"**
4. Click the **"ENABLE"** button
5. Wait a few minutes for it to propagate

### Step 3: Verify
1. Go to **"APIs & Services"** → **"Enabled APIs"**
2. You should see **"Google Calendar API"** in the list

### Step 4: Try Syncing Again
1. Go back to `admin/calendar_sync.php`
2. Click "Sync to Calendar"
3. It should work now!

## Alternative: Direct Link
You can also use this direct link to enable it:
https://console.developers.google.com/apis/api/calendar-json.googleapis.com/overview?project=922156120830

## Note
After enabling, wait 2-3 minutes for the changes to propagate through Google's systems before trying to sync again.

