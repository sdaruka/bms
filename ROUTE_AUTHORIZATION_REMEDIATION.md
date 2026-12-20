# Route authorization remediation

Status: ALL PHASES COMPLETE — full multi-company route authorization implemented, tested, and verified. Registration no longer hardcodes company_id = 1 (synced with [ROUTE_AUTHORIZATION_PLAN.md](ROUTE_AUTHORIZATION_PLAN.md)).

## Findings to address

- **Unverified password reset (`POST /resetpasswordpost`):** Resets any user's password via email/phone without OTP or token verification.
- **Unregistered `AuthServiceProvider` & missing `super-admin` gate:** `bootstrap/providers.php` (Laravel 12) does not load `AuthServiceProvider`, and `can:super-admin` middleware has no defined gate.
- **Broken webhook & subscription guards:** `POST /payment/webhook` is trapped inside `check.auth` + `auth` + CSRF; `CheckSubscription` bypasses checks for every role; `GoogleController` skips `is_active` and `company_id` checks.
- **Suspended sessions not revoked:** `check.auth` does not check `users.is_active` or `companies.is_active` on active sessions.
- **Missing multi-tenant model isolation:** `AccountController` hardcodes `Account::firstOrCreate(['id' => 1])` across all companies; 9 models lack `BelongsToCompany` (`Account`, `Attendance`, `CustomerGroup`, `CustomerCommunication`, `SalaryPayment`, `StaffSalary`, `Invoice`, `PaymentTransaction`, `Subscription`); `exists:` / `unique:` rules, polymorphic `Type:ID` strings in `FinancialController`, and `order_number` generation are not company-scoped.
- **Company-switching role mismatch:** `CompanyController::switch()` updates `users.company_id` without syncing `company_user.role` or verifying `$company->is_active`.
- **Missing route & controller authorization:** Most web routes only use `check.auth`. `POST /customer`, accounts, financials, measurements, customer groups, products, orders, attendance, payroll, reports, subscription/payments, notifications (`markAsRead`), user ledgers (`showLedger`/`printLedger`), API sync, customer communications (registered in both `web.php` and `api.php`), and WhatsApp endpoints lack consistent role/ownership guards.
- **User policies & self-updates:** `UserPolicy` does not enforce active-company membership; `AuthServiceProvider`'s `Gate::before` bypasses without company checks; `UserController::update()` relies solely on `UpdateUserRequest` when `auth()->id() === $user->id`.
- **Dead / orphaned routes:** `NotificationController@markAsReadApi`, `AccountController@show`, `SubscriptionPlanController@show`, and unused `CustomerController`.
- **Public & webhook exceptions:** Public landing/legal/health routes and WhatsApp/payment webhooks remain outside admin auth, with signature validation enforced on both webhooks.

## Remediation plan

1. **Phase 0 — Critical auth & data-isolation fixes:** Remove `/resetpassword*`, register `AuthServiceProvider` in `bootstrap/providers.php`, define `super-admin` gate, fix `CheckSubscription`, move `/payment/webhook` out of `auth`/CSRF, enforce `is_active` in `check.auth` & `GoogleController`, add `BelongsToCompany` to missing models, remove hardcoded `Account` `id=1`, scope `unique:`/`exists:`/polymorphic `Type:ID` inputs and `order_number` by `company_id`, sync `company_user.role` on switch, and clean up dead routes.
2. **Access matrix & self-service rules:** Use `users.company_id` (DB) synced with `company_user.role` as the authoritative active-company context. Keep staff/customer/tailor/artisan access for own profile, own notifications, self-attendance, own/assigned orders, customer self-service orders (`Pending Approval` until admin/staff approves), and role-scoped `/api/sync-all`. Allow `staff` (and `admin`) to create **customers** via the Order → Add Customer modal (`POST /customer`, role forced to `'customer'`), while keeping `/users/*` management admin-only.
3. **Reusable middleware & missing-`company_id` fallback:** Implement `company.active`, `company.member`, `role.admin`, and `role.staff`. Never fall back to `company_id = 1`: auto-assign if 1 active company in `company_user`, redirect to company picker if >1, log out with an error if 0, and redirect super admins to `/super-admin/companies` when `company_id` is `null`.
4. **Split mixed route groups:** Separate self-service (`check.auth`, `company.active`), staff+admin (`role.staff`), admin-only (`role.admin`), and super-admin (`super.admin`) routes instead of gating entire prefixes as admin-only.
5. **Controller & policy hardening:** Enforce company + role + ownership checks across `UserPolicy`, `CustomerCommunicationPolicy` (both `web.php` and `api.php`), `OrderController`, `FinancialController`, `AccountController`, `PayrollController`, `AttendanceController`, `ReportController`, `SubscriptionController`, `PaymentController`, `NotificationController`, `SyncController`, and `WhatsAppController`.
6. **Tests & verification:** Add feature/unit tests for guests, customers, staff, tailors/artisans, same-company admins, cross-company admins, missing/inactive `company_id`, super admins, and signed webhooks; verify `php artisan route:list` and run the test suite.

## Reference files

- `ROUTE_AUTHORIZATION_PLAN.md`
- `bootstrap/app.php`
- `bootstrap/providers.php`
- `routes/web.php`
- `routes/api.php`
- `app/Http/Middleware/RedirectIfNotAuthenticated.php`
- `app/Http/Middleware/CheckSubscription.php`
- `app/Http/Middleware/CheckSuperAdmin.php`
- `app/Providers/AuthServiceProvider.php`
- `app/Policies/UserPolicy.php`
- `app/Policies/CustomerCommunicationPolicy.php`
- `app/Traits/BelongsToCompany.php`
- `app/Models/Scopes/TenantScope.php`
