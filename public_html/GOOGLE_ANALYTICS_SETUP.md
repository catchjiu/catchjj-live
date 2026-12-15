# Google Analytics Setup Guide

This guide will help you set up Google Analytics tracking for your website.

## Step 1: Create a Google Analytics Account

1. Go to [Google Analytics](https://analytics.google.com/)
2. Sign in with your Google account
3. Click "Start measuring" or "Admin" → "Create Account"
4. Fill in your account details:
   - Account name: "Catch Jiu Jitsu" (or your preferred name)
   - Click "Next"

## Step 2: Set Up a Property

1. Property name: "Catch Jiu Jitsu Website" (or your preferred name)
2. Select your time zone and currency
3. Click "Next"
4. Fill in business information:
   - Industry category: Select the most appropriate
   - Business size: Select appropriate size
   - How you intend to use Google Analytics: Select relevant options
5. Click "Create"

## Step 3: Get Your Measurement ID

1. After creating the property, you'll see a "Data Streams" section
2. Click "Add stream" → "Web"
3. Enter your website URL (e.g., `https://yourdomain.com`)
4. Enter a stream name (e.g., "Main Website")
5. Click "Create stream"
6. You'll see your **Measurement ID** (format: `G-XXXXXXXXXX`)
7. **Copy this Measurement ID** - you'll need it in the next step

## Step 4: Add Tracking Code to Your Website

### Option A: For PHP Pages (Recommended)

1. Open `google_analytics.php` in your project
2. Find the line: `$ga_measurement_id = 'G-XXXXXXXXXX';`
3. Replace `G-XXXXXXXXXX` with your actual Measurement ID
4. Include the file in your PHP pages by adding this line in the `<head>` section:
   ```php
   <?php include 'google_analytics.php'; ?>
   ```

### Option B: For HTML Pages (like index.html)

1. Open `index.html` (or any HTML file)
2. Find the `<head>` section
3. Add the following code **right after** the `<meta charset="UTF-8">` line:
   ```html
   <!-- Google tag (gtag.js) -->
   <script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"></script>
   <script>
       window.dataLayer = window.dataLayer || [];
       function gtag(){dataLayer.push(arguments);}
       gtag('js', new Date());
       gtag('config', 'G-XXXXXXXXXX');
   </script>
   ```
4. Replace `G-XXXXXXXXXX` with your actual Measurement ID in both places

### Option C: For All Pages (Best Practice)

If you want tracking on all pages, you can:

1. **For PHP pages**: Add `<?php include 'google_analytics.php'; ?>` to each page's `<head>` section
2. **For HTML pages**: Manually add the script tags to each page's `<head>` section
3. **For dynamic pages**: If you have a common header/template file, add it there once

## Step 5: Verify Installation

1. After adding the tracking code, visit your website
2. Go to Google Analytics → Admin → Data Streams
3. Click on your web stream
4. Look for "Tagging status" - it should show "Receiving data" within 24-48 hours
5. You can also use the "Test your implementation" link for real-time verification

## Quick Test

To test if tracking is working:

1. Visit your website in a browser
2. Open Google Analytics → Reports → Realtime
3. You should see your visit appear within a few seconds

## Important Notes

- **Privacy**: Make sure you comply with privacy laws (GDPR, CCPA, etc.) by adding a cookie consent banner if required
- **Testing**: It may take 24-48 hours for data to appear in standard reports, but real-time reports work immediately
- **Measurement ID Format**: Always starts with `G-` followed by alphanumeric characters

## Need Help?

- [Google Analytics Help Center](https://support.google.com/analytics)
- [GA4 Setup Guide](https://support.google.com/analytics/answer/9304153)

