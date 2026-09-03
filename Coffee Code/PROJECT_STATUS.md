# Coffee Code project status

## Completed

- Laravel 12.68 application with public home, menu, story, gallery, visit, contact, sitemap and health routes.
- Protected administrator dashboard and CMS for categories, menu items, story, gallery, testimonials, messages, site/SEO settings and homepage hero/signature content.
- Desktop/mobile hero image and optional MP4/WebM video management with image fallbacks.
- Persistent browser-side WhatsApp order composer with defensive local-storage parsing and quantity/value limits.
- Idempotent reference/demo seeding and managed public storage.
- Guest dine-in, takeaway, and delivery checkout with server-owned pricing, table/area snapshots, delivery minimums, and fees.
- Secure opaque table QR tokens with activation, regeneration, PNG output, and printable table sheets.
- Cashier POS, controlled discounts, payments, immutable item snapshots, status history, cancellations, and stable 80 mm receipts.
- Admin/manager/cashier authorization, staff management, profiles, delivery areas, operations dashboard, and order filtering.

## Security

- CSRF-protected mutations, session regeneration on login, invalidation/token regeneration on logout, generic login failures and login/contact throttling.
- Active administrators and managers pass operational admin middleware; sensitive Users and Settings modules require the exact `admin` role. Cashiers use staff-only order/POS routes. Inactive sessions lose protected access.
- Dedicated Form Requests for menu, category, settings, contact and shared content mutations.
- Raster MIME/extension/size/dimension validation, defensive GD decoding/encoding, randomized WebP names, allow-listed module directories and ownership-scoped deletion.
- Gallery image required on create; existing image retained on update without replacement. Favicon is limited to PNG/WebP.
- URL schemes constrained for directions and CTA settings; phone/WhatsApp/Instagram formats are constrained.
- Security headers: nosniff, same-origin framing, strict-origin referrer policy and restricted browser permissions.

## Tests

Current final result is recorded after the final verification run in the engineering handoff. The suite contains only behavior-focused feature tests; the placeholder assertion test was removed. Tests use SQLite in memory.

## MySQL Verification

Local runtime is configured for the dedicated `coffee_code` database on XAMPP. The installed XAMPP server identifies itself as MariaDB 10.4.32 (MySQL protocol/driver compatible), not Oracle MySQL 8. Clean migration, repeated seed counts and duplicate deltas are recorded in the final handoff.

## Production Build

Vite output is written to `public/build`. Final build and dependency-audit results are recorded in the engineering handoff.

## Demo / Placeholder Values

- Phone and WhatsApp: `+961 70 000 000`
- Demo menu prices/descriptions from `demo-menu.json`
- Temporary extracted logo/favicon
- Generic Ferzoul directions search URL
- Starter testimonials
- Reference-resolution/cropped client imagery

## Remaining Client Inputs

- Original logo/favicon and final high-resolution desktop/mobile imagery or approved hero video
- Confirmed menu, pricing, availability and product photos
- Real phone/WhatsApp, precise map pin/directions URL and approved social links
- Approved testimonials, privacy/legal copy and final production hosting credentials
- Oracle MySQL 8 staging verification if the production host differs materially from the locally verified XAMPP MariaDB environment
