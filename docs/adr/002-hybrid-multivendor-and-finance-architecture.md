# ADR-002: Hybrid Multi-Vendor Marketplace, Order Splitting & Finance Invariants

- **Status:** Accepted & Implemented across Phases MV-1 – MV-7 (2026-11-28)
- **Extends:** [`ADR-001: Target Technology Stack and Modular Monolith Architecture`](001-technology-stack-and-modular-monolith.md)
- **Governing Skill:** `Skills/xhlopy-ecommerce-engineering-skill/SKILL.md`

## Context

Following the single-merchant baseline (Catalog, Cart, PayMongo Checkout, Auth/2FA/Passkeys, Inventory & Operations), XHopy expanded into a **Hybrid Multi-Vendor Marketplace** while retaining strict modular-monolith isolation (`backend/app/Domain/*` and `frontend/src/modules/*`) and backward compatibility with flagship `XHopy Official` orders.

## Owner-Confirmed Business Policies (Q1 – Q5)

1. **Q1 — Seller Verification & Private Evidence Storage:**
   - Sellers register and complete an onboarding profile (`business_name`, `business_type`, `contact_phone`, `business_address`, `store_name`, optional `tax_identifier` / `payout_notes`) and upload required verification evidence (`GovernmentId`, `BusinessRegistration`) stored on private disk paths.
   - Storefront access and operational selling routes stay locked behind `EnsureApprovedSeller` (`SellerStatus::Approved` + `StoreStatus::Active`).
   - Only `Super Admin` may approve, reject, suspend, or reactivate sellers; staff with `sellers.review` can move applications to `Under Review` and inspect verification documents via audited private download endpoints.
   - Brand impersonation protection rejects non-official store registration or renames targeting `"XHopy Official"` (`xhopy-official`).

2. **Q2 — Commission Rules & Suborder Snapshotting:**
   - Configurable versioned `commission_rules`: **5%** (`500` bps) global default for approved third-party seller stores, **0%** (`0` bps) for flagship `XHopy Official`, with optional per-store effective-dated overrides managed exclusively by `Super Admin` (`manage-finance`).
   - On transition to `Paid`, `SellerFinanceService::recordSuborderSettled()` locks `commission_rule_id`, `commission_rate_bps`, `commission_amount`, and `net_seller_amount` onto `seller_orders` and `commission_entries`. Subsequent rule updates never mutate historical settled orders.

3. **Q3 — Multi-Seller Shipping Allocation:**
   - Approved flat **₱0.00 Free Shipping** across parent `orders` and child `seller_orders` (`shipping_amount = '0.00'`), reserving clean schema fields (`shipping_amount`) if carrier/store rate tables are introduced post-launch.

4. **Q4 — Order Splitting, Independent Fulfillment & Parent Rollup:**
   - `PlaceOrderAction` splits multi-store carts atomically into child `seller_orders` (`{ORDER_NUMBER}-S1`, `-S2`, ...), reserving stock per item via `InventoryReservationService`.
   - Before payment confirmation (`PendingPayment`), customer/system cancellations cancel the parent and all child `seller_orders` atomically and release all reserved inventory.
   - Once `Paid`, approved sellers independently fulfill only their own store's `seller_orders` (`Paid -> Processing -> Shipped` with carrier/tracking `-> Delivered`) enforced by `SellerOrderPolicy`.
   - Post-payment cancellations and refunds remain Admin-governed per `seller_order` (`Admin` role required for `Refunded`), keeping sibling suborders isolated and rolling parent `Order` status up deterministically via `OrderStateRollup`.

5. **Q5 — Balance Maturity Hold, Withdrawals & Super Admin Payouts:**
   - **7-day holding window** (`hold_until = delivered_at + 7 days`) after suborder `Delivered` completion before net seller earnings mature into `Available Balance`.
   - **₱500.00 minimum withdrawal** (`50000` centavos) checked atomically inside a store row lock (`lockForUpdate()`) before inserting a `SellerPayout` (`Pending`) and debiting `seller_ledger_entries`.
   - Financial movements are stored strictly in append-only `seller_ledger_entries` (`OrderEarning`, `OrderReversal`, `PayoutDebit`, `PayoutRejectionCredit`) reconciled deterministically in integer centavos.
   - Super Admin (`manage-finance`) reviews withdrawals, confirms bank/e-wallet disbursement with an optional `external_reference`, or rejects with mandatory review notes (returning funds via `PayoutRejectionCredit`). Post-payment cancellations/refunds append compensating negative `OrderReversal` entries cleanly.

## Security & Quality Enforcements

- **Tenant & Privilege Boundaries:** Server-derived store ownership (`User::approvedStore()`), explicit IDOR/BOLA authorization policies (`CatalogPolicy`, `SellerOrderPolicy`, `SellerProfilePolicy`, `OrderPolicy`), least-privilege `StaffPermission` matrix, and configurable strict privileged MFA (`AUTH_REQUIRE_PRIVILEGED_MFA` / `fortify.require_mfa_for_privileged`).
- **Deployment & Infrastructure Controls:** Configurable reverse-proxy header trust (`TRUSTED_PROXIES` / `config/trustedproxy.php` wired in `bootstrap/app.php`) and private-only catalog media / seller KYC disk resolution (`FILESYSTEM_PRIVATE_DISK`, defaulting to `local` and disallowing `public`).
- **Automated Quality Gates:** `vp check`, `node scripts/check-module-boundaries.mjs` (`0` violations), strict `vue-tsc` + `e2e/tsconfig.json`, Laravel Pint, Larastan Level 7, Pest feature + architecture tests (`tests/Feature/ArchTest.php`), `composer audit`, `npm audit`, and isolated multi-portal Playwright E2E verification.
