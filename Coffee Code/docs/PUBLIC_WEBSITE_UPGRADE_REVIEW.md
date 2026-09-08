# Public website upgrade review — 7 September 2026

## Mobile
Compact espresso navigation panel with backdrop, close SVG, keyboard focus handling, body scroll lock, active page state and social links. Header and bottom Order counts are readable through double digits. Reduced hero height, compact image-and-copy Fresh Bites cards, naturally sized signature slides, and two-column editorial mobile gallery replace compressed desktop layouts. Decorative precision layers are removed on phones.

Rendered Chrome QA covers Home, Menu, Our Story, Gallery, Visit Us, Feedback, cart, checkout and navigation at 320x568, 360x800, 375x812, 390x844, 414x896, 430x932, 768x1024, 1024x768, 1366x768, 1440x900 and 1920x1080. Screenshots and overflow checks are in `.visual-qa-public-upgrade`.

## Motion
IntersectionObserver reveals headings, bites, reviews and gallery cards; phone motion uses 14px / 450ms, desktop 26px / 650ms. Signature swipe, circular SVG controls and scroll thresholds update the active drink without intercepting scrolling. Slideshow requests the next image only when it is needed, runs only on screen and pauses in background tabs. Reduced-motion preference stops automatic transitions. Content remains visible without the new reveal system.

## Cart
Espresso order header, clear count, thumbnail rows, readable unit and line totals, refined quantity controls and sticky subtotal/checkout footer. Existing product IDs, quantities, persistence, checkout submission and server pricing are retained. Add confirmations disappear automatically. Explicit Add to Order controls avoid accidental additions during swipes.

## Featured Products
Admin Menu Items now offers Featured (homepage menu preview), Signature / homepage feature, and Fresh Bites homepage. Sort order determines placement. Signatures show up to eight selected items, preview six and bites three. The first selected signature supplies the house selection panel. Only active and available products are selected; category visibility is respected for the main homepage product sections. Existing Featured selections and Fresh Bites category membership were safely backfilled into the new flags.

## Feedback
The existing `/contact` URL now presents Customer Feedback with name, optional phone, rating and feedback. Submissions are stored as pending, inactive testimonials. Admin Feedback / Testimonials shows date, rating, status and approve/reject controls; edit pages show private contact details. Only approved AND active records are public. CSRF, throttling, honeypot validation, text limits and escaped output are retained. Dashboard alerts now show pending feedback. Previous contact messages remain available in a historical archive, with no data deletion.

## Gallery
Repeatable bulk uploads (20 files per request; no total gallery limit), previews, captions, alt text, activation, editing, deletion and sort order. Public gallery initially renders 12 records; Load More requests and appends another page. Standard page URLs work without JavaScript. Lightbox supports SVG previous/next/close, keyboard arrows/Escape and touch swipes. Homepage Moments now uses active CMS gallery images.

## Visit Us
Business name, address, hours, phone, directions and social contacts come from Settings. Visit page offers Directions, Call and WhatsApp where configured.

## Social
Existing Instagram setting accepts a handle or HTTPS Instagram URL. TikTok URL is new; the existing WhatsApp number is reused. Available links appear in the footer, mobile navigation and Visit Us. Empty social settings produce no dead icons. External links use safe rel attributes. No TikTok account URL was invented; enter the real account in Settings to display it. Floating WhatsApp respects the bottom safe area and hides behind open ordering dialogs.

## Performance
Hero remains high-priority and supports the existing optional mobile image. Below-fold photography uses lazy loading and reserved dimensions/aspect ratios. Secondary slideshow images initially have no src, preventing eager downloads of the entire slideshow. Gallery is paginated and lazy-loaded. New managed uploads are encoded as WebP and bounded to 960px for menu, 480px for testimonial images, and 1400px for gallery/slideshow. Existing original files are preserved.

## Regression
Isolated browser database: invalid checkout created zero orders, displayed inline errors and preserved cart. Takeaway, dine-in, delivery and table-QR each created exactly one order, showed success, cleared the cart and appeared exactly once in Cashier (four unique orders total). Browser checks also passed feedback pending/approve/reject, bulk gallery upload, lightbox next/previous/swipe, Load More, deferred slideshow loading and reduced motion.

## Tests
`php artisan optimize:clear` passed.
`php artisan test`: 55 passed, 398 assertions. Final test log: `.visual-qa-home/public-tests-final.txt`.
Browser evidence: `.visual-qa-public-upgrade/responsive-results.json`, `.visual-qa-public-functional/results.json`, `.visual-qa-public-cms/results.json`, `.visual-qa-public-final/results.json`.
Two older slideshow tests were updated to match the pre-existing independent slideshow CMS (no story-stage field; demo slideshow fallback), and the old contact test now tests feedback.

## Build
`npm.cmd run build` passed: Vite 6.4.3, 79 modules, 1.24 seconds. Windows PowerShell blocked npm.ps1, so npm.cmd ran the same package build script.

## Migration
`2026_09_07_000001_public_feedback_and_features.php` adds testimonial status/private contact columns and product signature/home_bites flags, preserves all records, and backfills existing selections/approved testimonials. Applied locally with `php artisan migrate --force`. Apply this migration when deploying the changed application elsewhere. No reset, commit or push was performed.

READY FOR FINAL PUBLIC WEBSITE REVIEW
