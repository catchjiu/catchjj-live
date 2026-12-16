# Spam Protection Implementation for Contact Form

This document outlines the comprehensive spam protection measures implemented on the contact form (free trial form) in `index.html`.

## Overview

The contact form now includes multiple layers of spam protection to prevent automated submissions while maintaining a good user experience for legitimate users.

## Implemented Protection Measures

### 1. Google reCAPTCHA v2
- **Purpose**: Distinguishes human users from bots using Google's advanced bot detection
- **Implementation**: Integrated with callback functions for form validation
- **User Experience**: Simple checkbox verification that most users are familiar with

### 2. Honeypot Field
- **Purpose**: Hidden form field designed to trap automated bots
- **Implementation**: Invisible field with a generic name (`website`) that bots commonly fill out
- **Security**: Bots that fill this field are silently rejected while legitimate users never see it

### 3. CSRF (Cross-Site Request Forgery) Protection
- **Purpose**: Prevents malicious sites from submitting forms on behalf of users
- **Implementation**: Random token generated on page load and validated on submission
- **Security**: Each form submission requires a unique, valid token

### 4. Client-Side Rate Limiting
- **Purpose**: Prevents rapid-fire form submissions from the same user
- **Implementation**: 30-second cooldown between submissions enforced via JavaScript
- **User Experience**: Clear feedback when trying to submit too quickly

### 5. Submission Attempt Limits
- **Purpose**: Limits the number of form submissions per session
- **Implementation**: Maximum of 5 attempts per session with visual feedback
- **Security**: Prevents abuse while allowing legitimate retries

### 6. Input Validation
- **Purpose**: Ensures data quality and prevents malicious input
- **Implementation**: HTML5 validation attributes + JavaScript validation
- **Features**: Real-time validation feedback, pattern matching, length restrictions

### 7. Real-time Form Validation
- **Purpose**: Provides immediate feedback to users as they type
- **Implementation**: Visual indicators (green/red borders) and helpful messages
- **User Experience**: Users know immediately if their input is valid

## Configuration Required

**reCAPTCHA Setup**: This implementation uses the existing reCAPTCHA configuration from `signup.html`:

1. **Site Key** (public): PHP forms read `RECAPTCHA_SITE_KEY` via `getenv`, falling back to `6LduCkkuAAAAAM7xbExnIN5k60KYjaE-JXUohKEB`. Static HTML (`signup.html`, `comp/signup.html`) hardcodes that same public key.
2. **Secret Key**: set the `RECAPTCHA_SECRET_KEY` environment variable (read via `getenv` in the form handlers). Do not commit the secret.

The reCAPTCHA keys are shared between the signup form and free trial contact form, providing consistent spam protection across the site.

**Note**: If you need to change the reCAPTCHA keys, update:
- Coolify env `RECAPTCHA_SITE_KEY` (optional; PHP fallback is in `includes/recaptcha_site_key.php`)
- Coolify env `RECAPTCHA_SECRET_KEY` (secret key; handlers read it with `getenv`)
- Static HTML site keys in `signup.html` and `comp/signup.html`

## Form Submission Flow

1. **Page Load**: CSRF token generated, form validation initialized
2. **User Input**: Real-time validation provides immediate feedback
3. **reCAPTCHA**: User completes verification, enabling submit button
4. **Form Submission**: Client-side validation + spam protection checks
5. **Server Processing**: Server-side reCAPTCHA verification + additional checks
6. **Response**: Success/error message displayed to user

## Security Features

- **Server-side reCAPTCHA verification** using Google's API
- **Honeypot field validation** to catch automated submissions
- **CSRF token validation** to prevent cross-site attacks
- **Server-side rate limiting** (30-second cooldown)
- **Input sanitization** and validation
- **Session-based tracking** of submission attempts

## Testing Guidelines

### Test Normal Usage
1. Fill out form with valid data
2. Complete reCAPTCHA verification
3. Submit form - should work normally

### Test Spam Protection
1. Try submitting without reCAPTCHA - should be blocked
2. Fill honeypot field - should be silently rejected
3. Submit multiple times quickly - should be rate limited
4. Submit without CSRF token - should be rejected

### Test Validation
1. Enter invalid data - should see real-time feedback
2. Try submitting with invalid data - should be blocked
3. Test all required fields - should enforce completion

## Maintenance

### Regular Checks
- Monitor error logs for bot detection patterns
- Review reCAPTCHA analytics in Google Admin Console
- Check for any unusual submission patterns

### Updates
- Keep reCAPTCHA keys secure and rotate if needed
- Monitor Google reCAPTCHA service status
- Update validation patterns if form requirements change

## Browser Compatibility

- **Modern Browsers**: Full support for all features
- **JavaScript Required**: All protection measures require JavaScript
- **Fallback**: Form gracefully degrades if JavaScript is disabled

## Performance Impact

- **Minimal**: reCAPTCHA loads asynchronously
- **Validation**: Client-side validation is lightweight
- **Server Load**: Reduced through client-side filtering

## Future Enhancements

- **IP-based rate limiting** for additional server-side protection
- **Machine learning** integration for advanced bot detection
- **Analytics dashboard** for monitoring spam patterns
- **A/B testing** different protection measures