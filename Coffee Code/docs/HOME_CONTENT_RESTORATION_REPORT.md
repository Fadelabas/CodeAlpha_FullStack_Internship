# Coffee Code homepage content restoration

## Original images restored

- Hero: `images/brand/hero-coffee-code-v2.webp`.
- Menu teaser: each restored database product uses its existing `image_path`.
- Pistachio summer feature: `images/menu/pistachio-latte-v2.webp` with “PISTACHIO CODE”, “Your summer code.” and “Try the Pistachio Latte”.
- Bean to Moment: existing Admin slideshow remains authoritative; its original local fallbacks remain `precision-pour.webp`, `cappuccino.webp`, and `hero-coffee-code-v2.webp`.
- Moments: `hero-coffee-code-v2.webp`, `iced-spanish-latte.webp`, `butter-croissant.webp`, and `precision-pour.webp`.

## Original products restored

- Menu teaser: Cappuccino, Iced Spanish Latte, Pistachio Latte, Iced Matcha Latte, Butter Croissant, and Cheesecake Slice.
- Signature Codes: Coffee Code Signature, Pistachio Latte, Iced Caramel Latte, and Iced Spanish Latte.
- Fresh Bites: Butter Croissant, Turkey & Cheese Croissant, and Halloumi Sandwich.
- Seasonal feature: Pistachio Latte.

The homepage queries no longer impose arbitrary item caps. Admin selection remains authoritative, so additional selected items appear rather than being silently discarded.

## Database and media integrity

Migration `2026_09_07_000002_restore_original_home_content.php` restores the default homepage flags and stores the seasonal product ID. It does not insert products, duplicate media, or delete data. Before/after audit results:

- Orders: 30 → 30.
- Order items: 36 → 36.
- Products: 27 → 27.
- Categories: 6 → 6.
- Users: 2 → 2.
- Gallery items: 3 → 3.
- Testimonials: 3 → 3.
- Product IDs and image paths: unchanged for all 27 products.
- Missing product image files: zero.

## Preserved upgrade work

Responsive layouts, premium mobile navigation and cart, scroll reveals, product swipe, feedback moderation, gallery pagination/lightbox, Visit Us and social settings, lazy loading, deferred Bean to Moment image sources, reduced-motion handling, checkout validation, and server-side price/order behavior remain in place.

Product images in the teaser, Signature, Pistachio and Fresh Bites sections open the existing product sheet. All Add to Order controls use the same cart handler.

## Verification

Rendered Chrome checks passed at 390×844, 430×932, 768×1024, 1366×768, and 1920×1080. At every size:

- Home, Menu, Our Story, Gallery, Visit Us and Feedback rendered without horizontal overflow.
- All six teaser products, four signatures, three bites, Pistachio feature and four original Moments images were present.
- Visible section images decoded successfully.
- Mobile navigation, deferred slideshow loading and mobile crossfade remained functional.

Admin checks passed for changing/restoring the seasonal item and deselecting/reselecting a teaser product.

Cart checks passed: all six restored teaser controls produced six unique cart rows; adding the same item again incremented its quantity without creating a duplicate row. Product-image interactions worked for teaser, Signature, Pistachio and Fresh Bites. Invalid checkout created no order and preserved the cart. Takeaway, dine-in, delivery and QR ordering each produced one success state, cleared the cart and appeared once in Cashier.

## Final commands

- `php artisan optimize:clear`: passed.
- `php artisan test`: 57 tests passed, 425 assertions, 7.58 seconds.
- `npm.cmd run build`: passed; Vite 6.4.3 transformed 79 modules in 811 ms.

PowerShell blocks the `npm.ps1` shim on this machine; `npm.cmd run build` executes the same package script.

No commit or push was performed.
