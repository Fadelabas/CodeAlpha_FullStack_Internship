# Smoke-test checklist

- Verify public pages, mobile navigation, search, filters, cart, and checkout.
- Scan valid, invalid, inactive, and regenerated table QR URLs.
- Submit dine-in, takeaway, and delivery orders; verify minimum, fee, totals, snapshots, and reference.
- As cashier: create POS sale, discount with reason, update payment/status, cancel a disposable order, print/reprint receipt.
- As manager: verify operations work and Users/Settings return 403. As admin: manage a table, area, and disposable staff account.
- Run `php artisan migrate --force`, seed twice, `php artisan test`, `npm run build`, `composer audit --locked`, and `npm audit`.
- Verify HTTPS, debug off, backups, permissions, logs, 80 mm printer margins, and real-device QR scanning.
