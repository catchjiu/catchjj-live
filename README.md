# catchjj-live

Live copy of catchjj.com (from the 20i snapshot of 15 Dec 2026), packaged for Coolify.

- `public_html/` = webroot (`/var/www/html` in the container)
- `Dockerfile` = php:8.1-apache + mod_rewrite, mysqli/gd/mbstring/curl/zip, msmtp for mail()
- Persistent volumes: `/var/www/html/uploads`, `/var/www/html/cache`, `/var/www/catchjj_private`
- Mount `includes/push_config.local.php` (VAPID keys) as a file in Coolify.

Environment variables: DB_SERVER, DB_NAME, DB_USERNAME, DB_PASSWORD, SMTP_HOST, SMTP_PORT, SMTP_SECURE (tls|ssl), SMTP_USER, SMTP_PASS, SMTP_FROM, GEMINI_API_KEY, GEMINI_MODEL, BRIEF_SECRET_KEY, GEMINI_REVIEW_API_KEY, GOOGLE_CLIENT_SECRET, RECAPTCHA_SECRET_KEY, SITE_URL (optional; email links fall back to https://catchjj.com).

Self-serve trial signup: run the idempotent CLI migration, not `public_html/sql/trial_self_serve.sql`:

    php /var/www/html/cron/migrate_trial_self_serve.php

Coolify cron (every 15 minutes):

    php /var/www/html/cron/trial_emails.php
