---
trigger: always_on
description: Mandatory security standards for all PHP, Laravel, Blade, API, and database changes in FlyVio.
---

# FlyVio Secure Coding Rules

- **Authorization & IDOR:** Scope every user-facing booking, ticket, wallet, notification, support, and insurance query to `auth()->id()` (or verify ownership/role explicitly). Never trust IDs from request bodies or query strings.
- **Financial Integrity:** Recompute prices server-side from authoritative records, verify gateway signatures/amounts before marking `paid`, keep wallet ledgers immutable (`WalletTransaction`), and use `WalletService::creditOnce()` for idempotent refunds.
- **Secrets & Encryption:** Never hardcode credentials or log tokens/passwords. Store dynamic provider secrets (HyperPay, Tabby, Tamara, Travelopro) encrypted via `Crypt::encryptString()`, never echo them in HTML, and keep empty password inputs from overwriting saved secrets.
- **Admin Confirmation & Auditing:** Require admin password confirmation (`Hash::check`) for sensitive settings mutations and log security/financial/mode changes via `AuditService::log()`.
- **Validation & Output Escaping:** Pass `$request->validated()` (not `$request->all()`). Escape dynamic data in Blade (`{{ }}`) and JS (`textContent` / `.text()`)—never inject raw user or gateway JSON into `innerHTML`.
- **Private Files & SSL:** Store passports, bank transfer receipts, tickets, and support attachments on the `local` disk (served via authorized routes/signed URLs). Never disable TLS verification (`withoutVerifying()`) in production.
- **Operations Lock & Rate Limits:** Respect `operations.lock` middleware on search/booking/payment-initiation routes (leaving cancellations and in-flight `verify`/`callback` routes open). Keep rate limiters on auth, OTP, supplier search, payments, OCR, PDF, and webhooks.
- **Safe Migrations & Error Handling:** Preserve financial history with `RESTRICT` FKs and `SoftDeletes` instead of `CASCADE`. Never expose raw exception messages or stack traces in production API responses.
