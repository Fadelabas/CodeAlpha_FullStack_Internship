# Coffee Code operations

Staff sign in at `/admin/login`. Cashiers use `/cashier` for live orders and `/cashier/pos` for counter sales. Move orders through Accepted, Preparing, Ready, then Complete; deliveries continue through Out for delivery and Delivered. Cancellation requires a reason.

Payments support cash, card, cash on delivery, and other. First receipt view assigns a stable receipt number; reprints keep it. The print view includes 80 mm CSS. Discounts require a reason; cashiers are capped at 20 percent. All totals are server-calculated.

Manage tables and printable QR sheets at `/admin/tables`. Regenerating a token invalidates the old QR. Deactivation preserves history and gives scanners a friendly message. Delivery zones, fees, minimums, estimates, availability, and notes are at `/admin/delivery-areas`.

Only administrators manage users and global settings. Managers operate orders, menu, tables, delivery, and content. Cashiers have order, POS, receipt, and profile access only.
