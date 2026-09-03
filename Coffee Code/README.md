# Coffee Code / C&C

This working copy is the Coffee Code client deployment: premium public website, CMS, Website/General QR/Table QR ordering, and a staff-only Online Orders PWA. Coffee Code processes accepted orders in its external POS. The full master version with the built-in POS is archived separately.

## Coffee Code client workflow

- Set `BUILT_IN_POS=false` in deployment configuration. This developer-only flag removes POS navigation and makes POS routes return 404; there is no Admin toggle. The reusable POS code remains available for another deployment using `BUILT_IN_POS=true`.
- Cashier workflow is `NEW → ACCEPTED` or `NEW/ACCEPTED → CANCELLED`. Accept acknowledges the same online order for manual entry into the shop's external POS.
- `/cashier` is the installable **Coffee Code Orders** PWA. Install it from the staff dashboard where the browser supports `beforeinstallprompt`. Authentication is still required.
- Generate deployment-specific VAPID keys and set `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, and `VAPID_SUBJECT`. Never commit the private key. Web Push requires HTTPS in production; localhost is supported by browsers as a development secure context.
- Table QR links resolve opaque public UUID tokens and preselect their active table. General QR records `general_qr` source and requires the customer to select an active table for dine-in.
- Live orders are network-driven and never cached for offline display. Offline mode reports connection loss and resumes polling after reconnect.

Operator references: [operations](docs/OPERATIONS.md), [deployment](docs/DEPLOYMENT.md), [smoke tests](docs/SMOKE_TEST_CHECKLIST.md), and [backup/recovery](docs/BACKUP_AND_RECOVERY.md).

Laravel website and administration foundation for Coffee Code in Ferzoul, Zahle, Lebanon. It provides a database-driven public site, menu, gallery, contact inbox, homepage CMS and lightweight WhatsApp order composer. It does not take online payments.

## Requirements

- PHP 8.2 or newer with PDO MySQL, GD, fileinfo and mbstring
- Laravel 12 (currently installed: 12.68.0)
- MySQL 8+ for the intended production database; XAMPP MariaDB is suitable for local compatibility testing
- Composer 2
- Node.js 20+ and npm 10+

## Installation

1. Run `composer install`.
2. Copy `.env.example` to `.env` and set `APP_URL` plus the `DB_*` values for a dedicated MySQL database.
3. Run `php artisan key:generate`.
4. Run `php artisan migrate --seed`.
5. Run `php artisan storage:link`.
6. Run `php artisan admin:create` and enter a unique email and password of at least 12 characters. No default administrator is seeded and there is no registration route.
7. Run `npm install` and `npm run build` (or `npm run dev` during local frontend work).
8. Point the web server document root to `public/`, or use `php artisan serve` locally.

The seeder consumes `coffee-code-starter-assets/demo-menu.json` and uses stable unique keys so it can be rerun. Original reference assets remain under `coffee-code-starter-assets/`; browser copies are in `public/reference/`.

## CMS and uploads

Admin manages menu categories/items, story stages, gallery, testimonials, contact-message status, business/SEO settings, hero copy and CTAs, desktop/mobile hero images, an optional muted MP4/WebM hero video, and signature copy. Signature products are selected with the menu item's `featured` flag.

Managed raster files accept JPEG, PNG or WebP, have MIME/extension/size/pixel constraints, are decoded defensively, re-encoded to randomized WebP names and stored on Laravel's public disk. Favicon uploads intentionally accept only PNG/WebP. Gallery images are required on create and optional on edit. Video is restricted to MP4/WebM, 30 MB, and the `hero` directory.

## Tests and verification

- `php artisan test` uses in-memory SQLite for isolated automated behavior tests.
- Runtime compatibility must also be checked against a dedicated MySQL database with `php artisan migrate:fresh --seed`, then `php artisan db:seed` and row-count comparison. Never run `migrate:fresh` against production.
- Run `vendor/bin/pint`, `npm run build`, `composer audit --locked`, and `npm audit` before release.

## Production security

Use `APP_ENV=production`, `APP_DEBUG=false`, and the real HTTPS `APP_URL`. When HTTPS is active, set `SESSION_SECURE_COOKIE=true`; do not force secure cookies on HTTP localhost. Keep secrets only in `.env`, serve only `public/`, enable HTTPS/HSTS at the proxy, and back up both MySQL and `storage/app/public`.

The application applies `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, and `Permissions-Policy`. A CSP is intentionally not emitted by the application until deployment-specific scripts, structured data, Vite assets and any future map integration can be tested together; configure it at the proxy after that review.

## Client values still required

Replace the temporary social-media logo, reference-quality image crops, demo menu descriptions/prices, placeholder phone and WhatsApp (`+961 70 000 000`), placeholder directions URL and demo testimonials with owner-approved values before public launch.
