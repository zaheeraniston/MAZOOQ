# MAZOOQ Tea — Integrated E-Commerce & Business Management Ecosystem

**Taste the smile.** — A complete 3-in-1 PHP & MySQL digital commerce platform built for **MAZOOQ Tea** by **Neurox Technology**.

## Platforms Included
1. **MAZOOQ Store** (`/`) — Customer-facing Assam Tea E-Commerce Storefront with weight-wise variants (250g–2kg), live search, account-tied wishlists, promo coupons, UPI QR checkout with screenshot verification, single-page A4 tea-leaf GST Tax Invoices, and real-time order notifications.
2. **MAZOOQ Business** (`/admin/`) — Centralized Business Intelligence & Operations Panel with real-time Chart.js analytics, order & payment verification, product/category/variant management, inventory tracking, salesman KYC verification, commission & payout ledger, CMS, audit logs, and SQL backup.
3. **MAZOOQ Partner** (`/partner/`) — Installable Android & iOS Progressive Web App (PWA) featuring WebAuthn Biometric Login (Fingerprint / Face ID), KYC-gated referral links & QR codes, commission wallet, withdrawal requests, and live Admin notifications.

## Setup (XAMPP / Localhost)
1. Place the `mazooq` folder inside `htdocs/`.
2. Import `database/schema.sql` and `database/migrations_v2.sql` into MySQL (`mazooq_tea`).
3. Configure DB credentials in `includes/config.php` if needed (defaults to `root` / empty password on `127.0.0.1`).
4. Open `http://localhost/mazooq/`.

---
Developed by **Zaheer Abbas** • Founder of **Neurox Technology** ([neuroxtechnology.com](https://neuroxtechnology.com))
