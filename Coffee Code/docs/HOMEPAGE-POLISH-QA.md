# Homepage polish — September 6, 2026

## Findings and implementation

The hero buttons were left with inline `opacity: 0` and `transform: translate(0px, 16px)` after initialization. GSAP's delayed `from()` tween competed with the buttons' CSS `transition: all`, allowing the hidden state to become the tween's destination. The replacement uses explicit `fromTo` endpoints, clears animation styles, excludes the already animated kicker, and limits button CSS transitions to colors. Chrome verified opacity 1 and empty inline styles after loading.

Rapid cart clicks could capture the temporary `Added` label as the next restoration value. The existing `addItem` function now retains the original text, disables the triggering button for 1.2 seconds, updates the existing cart/count, and shows a 1.4-second accessible toast. Fresh Bites uses this same handler and database item IDs/prices. Unavailable products have disabled controls; inactive products are omitted. See all bites opens the actual Fresh Bites filter.

Admin → Website → Bean to Moment images (`/admin/content/bean-moment`) supports up to ten uploads per submission, preview, replacement, deletion, active/hidden state, numeric ordering, alt text, and optional association with an existing story stage. Existing manager/admin authorization and MediaRules/MediaService are reused. JPEG/PNG/WebP uploads are validated, safely decoded, resized to a maximum 1400-pixel edge, encoded as WebP, and stored with UUID names. Bulk creation is transactional and cleans up files if it fails.

The homepage rotates managed images every 2000 ms with a 650 ms crossfade. It decodes the next image before replacing the current one, maintains a stable frame, reserves room for expanded stage text, pauses out of view/on hidden pages, and respects reduced motion. A pause control is provided. One image has no interval; zero images retain the existing cappuccino fallback. Associations are explicit Admin data, not positional guesses.

Obsolete fixed-height/two-column story CSS was removed so mobile layouts stack correctly. A separate existing mobile rule made a closed checkout dialog visible below the footer; it now applies only to `[open]` dialogs. Server validation messages are displayed beside the corresponding checkout fields without changing backend validation.

WhatsApp uses the existing Site Settings `whatsapp` value. Formatting characters and a leading international `00` are removed; invalid/empty numbers do not render a button. The link uses wa.me and an encoded greeting. The real SVG icon has an accessible name, a 48–54 px target, safe-area spacing, and is hidden behind open customer overlays.

The logo asset `public/images/brand/coffee-code-sign.svg` embeds the exact supplied `reference-assets/coffee-code-logo.jpeg` behind a circular SVG clip. It is a masked photograph, not a redrawn logo or a transparent PNG. The source proportions, lettering, cup and steam are preserved. Navbar and footer use it when the setting still names the old default logo; custom Admin logo uploads remain authoritative. It also replaces the default favicon and is offered as an SVG PWA icon. Existing PNG PWA fallbacks remain. Admin text branding is unchanged.

## Database

Applied `2026_09_06_000001_create_bean_moment_images_table.php`. It adds only `bean_moment_images`, with a nullable stage foreign key (`nullOnDelete`), image path, alt text, order and active state. No existing records were reset or seeded in the business database. No homepage slideshow images were added to business data; Admin can select the desired photographs.

## Validation

- `php artisan migrate --force`: new migration completed.
- `php artisan optimize:clear`: all six cache-clearing operations completed.
- `php artisan test`: **51 passed, 368 assertions**, last full run **10.39 seconds**.
- `npm run build`: PowerShell initially blocked its npm.ps1 shim. `npm.cmd run build` ran the same package script successfully: Vite **6.4.3**, **76 modules transformed**, final build **1.38 seconds**. Main JS **187.39 kB / 71.59 kB gzip**.
- `node scripts/home-browser-qa.mjs`: **43 browser checks passed** using the actual production Vite build and a separate SQLite QA database.
- `$env:QA_VISUAL='1'; node scripts/home-browser-qa.mjs`: final CSS verification, **32 checks passed**.

Chrome DevTools drove real clicks, form submissions, file uploads and screenshots. Screenshots were visually inspected, including mobile story stacking, hero/navigation, Pistachio, bites, footer, checkout confirmations and Admin image management. This is browser emulation, not physical-device testing.

All requested viewports were exercised: 1920×1080, 1440×900, 1366×768, 1024×768, 768×1024, 430×932, 390×844, 375×812 and 360×800. Hero visibility, no horizontal overflow, closed checkout visibility and mobile navigation passed. Final screenshots and JSON results are in `.visual-qa-home/`.

Functional checks: rapid Pistachio clicks add once; all three bites add with the shared counter reaching four; labels remain intact; search finds the database product; WhatsApp URL is formatted; invalid checkout shows inline errors and creates zero orders while retaining the cart; takeaway/dine-in/delivery/QR dine-in each show success, reference and cleared cart. The isolated database contains exactly four resulting orders and Cashier feed contains each ID once. QR automatically selects its table. CMS bulk upload saves two records; images rotate; reduced motion pauses; hiding images verifies one/zero-image behavior; the bites menu link selects the correct filter.

Not verified: physical mobile devices, Safari/Firefox, installed PWA behavior, and opening an actual WhatsApp conversation. No WhatsApp message was sent. Existing PNG PWA icon fallbacks retain their prior artwork.

## Source file inventory

Created:

- `app/Models/BeanMomentImage.php`
- `database/migrations/2026_09_06_000001_create_bean_moment_images_table.php`
- `resources/js/bean-moment.js`
- `resources/css/home-polish.css`
- `public/images/brand/coffee-code-sign.svg`
- `tests/Feature/HomeContentTest.php`
- `scripts/home-browser-qa.mjs`
- `scripts/home-qa-bootstrap.php`
- `scripts/home-qa-router.php`
- `scripts/home-qa-data.php`
- `docs/HOMEPAGE-POLISH-QA.md`

Modified:

- `app/Http/Controllers/PublicController.php`
- `app/Http/Controllers/Admin/ContentController.php`
- `app/Http/Requests/ContentRequest.php`
- `app/Services/MediaService.php`
- `resources/views/public/home.blade.php`
- `resources/views/layouts/public.blade.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/admin/content/form.blade.php`
- `resources/views/admin/content/index.blade.php`
- `resources/views/admin/settings.blade.php`
- `resources/js/app.js`
- `resources/css/app.css`
- `resources/css/order-ux-public.css`
- `public/cashier-manifest.webmanifest`

The Vite build regenerated `public/build/manifest.json` and its referenced bundles. Changed public bundles are `app-CBalEJ1I.css`, `app-CdBV3XXS.css`, and `app-DFaXr-6v.js`. Framework compiled views/cache, PHPUnit cache, local QA SQLite/session files, QA uploads and screenshots are generated artifacts, not application source changes.
