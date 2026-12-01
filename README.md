# XHopy E-Commerce Platform

Production-oriented hybrid multi-vendor marketplace modular monolith for **XHopy**, built with **Laravel 13**, **PHP 8.3+**, **Vue 3 + TypeScript**, **Inertia.js 3**, **Tailwind CSS v4**, **shadcn-vue**, and **MySQL 8.4 LTS**.

All engineering work in this repository is governed by [`Skills/xhlopy-ecommerce-engineering-skill/SKILL.md`](Skills/xhlopy-ecommerce-engineering-skill/SKILL.md), [`docs/adr/001-technology-stack-and-modular-monolith.md`](docs/adr/001-technology-stack-and-modular-monolith.md), and [`docs/adr/002-hybrid-multivendor-and-finance-architecture.md`](docs/adr/002-hybrid-multivendor-and-finance-architecture.md).

---

## Marketplace Portals & Capabilities

- **Customer Portal & Storefront:** Multi-vendor catalog discovery, public storefronts (`/stores`, `/stores/{slug}`), multi-seller grouped cart & checkout splitting, server-authoritative totals (flat `₱0.00` free shipping per approved Q3 policy), PayMongo checkout + webhook reconciliation, split suborder tracking (`/orders/{order}`), wishlist, addresses, 2FA, and passkeys.
- **Seller Portal (`/seller/*`):** Verified onboarding application & private document uploads, store branding & profile management, product submission & moderation lifecycle, store-scoped CSV & manual inventory ledger, independent `seller_orders` fulfillment with carrier/tracking, 7-day post-delivery balance maturity ledger, and payout requests (`/seller/finance`).
- **Super Admin & Operations Portal (`/admin/*`):** Seller KYC review, approval, suspension & reactivation (`/admin/sellers`), catalog moderation (`/admin/catalog`), per-suborder order oversight & refunds (`/admin/orders`), granular Staff RBAC & security audit logs (`/admin/users`), operations analytics (`/admin/operations`), and Super Admin exclusive commission & payout disbursement governance (`/admin/finance`).

---

## Repository Directory Structure

```text
Noly/
├── backend/                     # Laravel 13 Backend (PHP 8.3+, Pest 5, Larastan, Pint)
│   ├── app/
│   │   ├── Domain/              # Modular monolith domain modules:
│   │   │   ├── Admin/
│   │   │   ├── Cart/
│   │   │   ├── Catalog/
│   │   │   ├── Checkout/
│   │   │   ├── Customer/
│   │   │   ├── Finance/         # Commission rules, immutable ledger, seller payouts
│   │   │   ├── Identity/
│   │   │   ├── Inventory/
│   │   │   ├── Orders/          # Parent orders, seller_orders splitting, state rollup
│   │   │   ├── Payments/
│   │   │   ├── Promotions/
│   │   │   └── Seller/          # Stores, seller onboarding, private verification docs
│   │   ├── Http/
│   │   │   ├── Controllers/     # Account, Admin, Cart, Catalog, Checkout, Orders, Seller, Settings, Storefront, Webhooks
│   │   │   ├── Middleware/      # Approved seller workspace & privileged MFA gates
│   │   │   └── Requests/
│   │   ├── Models/
│   │   └── Providers/
│   ├── config/
│   ├── database/
│   ├── public/                  # Web root (Vite outputs compiled assets to public/build)
│   ├── resources/views/         # Root Inertia Blade view (app.blade.php)
│   ├── routes/
│   ├── tests/                   # Pest 5 Unit, Feature, Marketplace, and Architecture tests
│   ├── artisan
│   └── composer.json
├── frontend/                    # Vue 3 + TypeScript Modular Frontend (Inertia 3, Tailwind v4, shadcn-vue)
│   ├── e2e/                     # Playwright E2E suites (customer, admin, MV-2..MV-6)
│   ├── scripts/                 # Module boundary enforcement checks
│   ├── src/
│   │   ├── actions/             # Auto-generated Wayfinder controller actions
│   │   ├── modules/             # Isolated domain modules (public barrels via index.ts):
│   │   │   ├── account/         # Auth, 2FA, passkeys, orders, wishlist, security, settings
│   │   │   ├── admin/           # Back-office operations, sellers, catalog, finance
│   │   │   ├── cart/            # Cart drawer, store grouping, and cart summary state
│   │   │   ├── catalog/         # Product cards, stores, pricing, rating, quantity, pagination
│   │   │   ├── checkout/        # Multi-seller checkout workflow & PayMongo sandbox
│   │   │   ├── seller/          # Seller onboarding, catalog, inventory, suborders, finance
│   │   │   └── storefront/      # Storefront shell, header/footer, categories, Daily Interest
│   │   ├── routes/              # Auto-generated Wayfinder typed routes
│   │   ├── shared/              # Cross-module UI primitives (shadcn-vue), layouts, composables, lib, types
│   │   ├── styles/app.css       # Tailwind CSS v4 & XHopy brand tokens
│   │   └── app.ts               # Dynamic Inertia 3 module page & layout resolver
│   ├── package.json
│   ├── playwright.config.ts
│   ├── tsconfig.json
│   └── vite.config.ts
├── docs/adr/                    # Architecture Decision Records (ADR-001, ADR-002)
└── Skills/                      # XHopy E-Commerce Engineering Skill
```

---

## Local Setup

```bash
# 1. Backend setup (from /backend)
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate

# 2. Frontend setup (from /frontend)
cd ../frontend
npm ci
npm run build
```

## Running Locally

```bash
# Terminal 1 — Start frontend Vite dev server (with Wayfinder & Inertia SSR)
cd frontend
npm run dev

# Terminal 2 — Start Laravel backend (if not served via Herd)
cd backend
php artisan serve
```

Then visit the Laravel URL (e.g. `http://127.0.0.1:8000` or `http://xhopy.test`). Vite (`http://localhost:5173`) provides hot module replacement automatically through `backend/public/hot`.

### Production Environment Highlights

- **Trusted Proxies:** Set `TRUSTED_PROXIES` (e.g. proxy CIDR or `*` behind a managed CDN/load balancer; configured via `config/trustedproxy.php` and `bootstrap/app.php`) so HTTPS scheme detection and client IP rate limiting work reliably.
- **Private Media & KYC Disk:** Catalog images and seller KYC verification documents use `FILESYSTEM_PRIVATE_DISK` (`local` by default, or `s3` when `league/flysystem-aws-s3-v3` and credentials are configured); the `public` disk is explicitly rejected for private storage.

---

## Quality Gates & Security Audits

```bash
# Full CI check from /backend (runs frontend lint + vue-tsc + Pint + Larastan + Pest)
cd backend && composer ci:check

# Individual Backend Checks (run inside /backend)
composer lint:check                  # Laravel Pint formatting check
composer types:check                 # Larastan (PHPStan level 7)
./vendor/bin/pest                    # Pest 5 unit, feature, marketplace, and architecture tests
composer audit --no-interaction      # Composer vulnerability advisory scan

# Individual Frontend Checks (run inside /frontend)
npm run check                        # Frontend formatting, lint, and module boundaries check
npm run types:check                  # Strict TypeScript check (vue-tsc + e2e/tsconfig.json)
npm run build                        # Production bundle build (outputs to ../backend/public/build)
npm run test:e2e                     # Playwright browser E2E suites
npm audit --audit-level=high         # Frontend dependency advisory scan
```
