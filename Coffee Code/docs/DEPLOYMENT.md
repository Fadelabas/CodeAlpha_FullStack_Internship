# Deployment

1. Use PHP 8.2+, Composer, Node/npm, MySQL/MariaDB, and point the web root to `public/`.
2. Configure `.env`: production URL/database/mail/cache/session, `APP_ENV=production`, `APP_DEBUG=false`, and HTTPS.
3. Run `composer install --no-dev --optimize-autoloader`, `php artisan key:generate`, `php artisan migrate --force`, `php artisan storage:link`, `npm ci`, and `npm run build`.
4. Run `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache`.
5. Back up database and uploaded storage, test restore, create named staff, replace demo passwords, print fresh HTTPS QR sheets, and execute the smoke checklist.

This app records payment methods but does not process online cards. Receipts are operational and are not certified fiscal/tax hardware integration.
