---
name: flyvio-secure-coding
description: Security review and implementation checklist for FlyVio (Laravel 12, Sanctum API, payments, Travelopro, private files, admin settings, and MySQL migrations). Activate when building or reviewing sensitive endpoints, auth flows, payment integrations, uploads, or migrations.
---

# FlyVio Secure Coding Checklist

Use this checklist before finalizing any feature or fix touching authentication, APIs, payments, uploads, admin controls, or the database.

## 1. Routes & Middleware
- Protect private API routes with `auth:sanctum`; `EnsureActiveUser` automatically revokes tokens for banned/inactive accounts.
- Apply appropriate throttles (`otp-request`, `otp-verify`, `supplier-search`, `payment-action`, `pdf-export`, `ocr-ai`, `webhook`, baseline `api`).
- Attach `operations.lock` to new search, booking, or payment-initiation routes. **Never** attach it to cancellations or in-flight payment `callback`/`verify` endpoints.

## 2. Authorization & Validation
- Scope queries to the authenticated owner (`where('user_id', $request->user()->id)`) or enforce explicit role/permission middleware (`isAdmin`, `isAgent`, `permission:...`).
- Validate every input with strict rules (bounds on numeric values, `min:1|max:100` on `per_page`, allowlists via `in:...`).
- Pass `$request->validated()` or explicit field arrays to models/services—never `$request->all()`.

## 3. Payments, Wallets & External Integrations
- Verify payment status, transaction binding, and paid amount server-side before marking bookings `paid`/`confirmed`.
- Use `WalletService::creditOnce()` for idempotent refunds; never update/delete existing `wallet_transactions` rows.
- Read provider credentials via encrypted config services (`HyperPayConfig`, `PaymentGatewayConfig`, `TraveloproConfig`)—never hardcode keys or echo secrets into HTML.
- Enforce TLS verification (`verify => true`) in production; only allow `withoutVerifying()` when `app()->isLocal()`.
- Verify HMAC signatures (`hash_equals`) on incoming webhooks.

## 4. XSS, Redirects & File Uploads
- Escape dynamic values in Blade (`{{ }}`) and DOM scripts (`textContent` / `.text()`).
- Sanitize return/redirect URLs with `SafeRedirect::sanitize()` and rich HTML with `HtmlSanitizer`.
- Store sensitive files (passports, receipts, tickets, support attachments) on the `local` disk and serve them via `PrivateFileController` or signed URLs.
- Use `ImageUploadService::storeAsWebp()` for public raster images (banners, logos, flags, landmarks, trips, avatars).

## 5. Admin Actions & Database Auditing
- Require admin password confirmation (`Hash::check`) for critical settings changes.
- Record sensitive mutations (mode switches, credential updates, wallet adjustments, lock toggles) with `AuditService::log()`.
- Use `RESTRICT` (not `CASCADE`) on financial foreign keys and `SoftDeletes` on users/bookings/bank accounts.
- Hide exception internals when `config('app.debug')` is `false`.

## 6. Verification Commands
- Lint modified PHP files: `php -l <path>`
- Run relevant security/integrity tests:
  - `php artisan test tests/Feature/SecurityHardeningTest.php`
  - `php artisan test tests/Feature/DatabaseIntegrityTest.php`
  - `php artisan test tests/Feature/HyperPayConfigTest.php`
  - `php artisan test tests/Feature/BookingOperationsLockTest.php`
