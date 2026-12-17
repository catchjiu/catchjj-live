#!/bin/sh
set -e
# msmtp config for PHP mail(), built from env at start (no secrets in the image)
cat > /etc/msmtprc <<EOF
defaults
auth on
tls on
tls_trust_file /etc/ssl/certs/ca-certificates.crt
logfile /proc/self/fd/2
account default
host ${SMTP_HOST:-smtp-relay.brevo.com}
port ${SMTP_PORT:-587}
tls_starttls $( [ "${SMTP_SECURE:-tls}" = "ssl" ] && echo off || echo on )
user ${SMTP_USER:-}
password ${SMTP_PASS:-}
from ${SMTP_FROM:-info@catchjj.com}
EOF
chown root:www-data /etc/msmtprc && chmod 640 /etc/msmtprc
# writable volumes may come up root-owned
mkdir -p /var/www/html/uploads /var/www/html/cache /var/www/catchjj_private
mkdir -p /var/www/catchjj_private/sessions
chown www-data:www-data /var/www/catchjj_private/sessions 2>/dev/null || true
chmod 700 /var/www/catchjj_private/sessions 2>/dev/null || true
chown -R www-data:www-data /var/www/html/uploads /var/www/html/cache /var/www/catchjj_private 2>/dev/null || true
exec docker-php-entrypoint "$@"
