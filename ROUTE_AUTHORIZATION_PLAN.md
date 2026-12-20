# Multi-Company Route Authorization Plan

**Status:** Approved — Ready for Phase 0 implementation  
**Scope:** `routes/web.php`, `routes/api.php`, middleware, policies, controllers, models, bootstrap  
**Goal:** Ensure every business route is protected by authentication + active-company membership + role authorization, while preserving intended public and self-service access. Critical auth and data-isolation bugs are fixed first (Phase 0).

---

## 1. Access model

| Actor | Can access own profile | Can access company data | Can access other companies | Can access super-admin |
|---|---|---|---|---|
| Guest | No | No | No | No |
| Authenticated user (customer/staff/tailor/artisan) | Yes | Only active company | No | No |
| Company admin | Yes | Own active company | No | No |
| Super admin | Yes | Any company | Yes | Yes |

**Key rule:** No business data may be read or written unless the request carries a valid active company context and the user is a member of that company. Super admin is the only exception.

### Staff / customer / tailor / artisan access is preserved

The plan does **not** remove legitimate access for staff, customers, tailors, or artisans. These roles keep access to:

- **Dashboard** — own company data only. `DashboardController` already filters orders/transactions by `user_id` for customers and by `assignedto` for tailors/artisans.
- **My profile** — view/edit own profile
- **Notifications** — own notifications
- **Orders** — own orders, assigned orders, and own-company order data (create, view, print, status updates where permitted). `OrderController::customerCreate()` and `customerStore()` already restrict to `role === 'customer'`.
- **Attendance** — self-attendance (check in/out, bulk month for own role where applicable)
- **Measurements** — own measurements and previous measurements
- **Customer creation from Order modal (`POST /customer`):** Staff (and admins) can create customers from the Order → Add Customer modal (`customers.store.simple`); the role is forced to `'customer'` regardless of request payload. Full user/staff/admin management (`/users/*`) remains admin-only.
- **Customer self-service order submission** — `/orders/customer-create` and `/orders/customer-store`

### Customer communications (API) — needs company scoping

`CustomerCommunicationController` (`routes/api.php`) uses `auth` middleware but the `index`, `store`, `update`, `destroy` methods accept a `User $customer` without verifying:
- The authenticated user belongs to the same company as the customer
- The authenticated user is authorized to view/log communications for that customer

**Plan addition:** Add company-scoped authorization to `CustomerCommunicationController` so a customer or staff member can only access communications for customers within their own company.

What changes is **company scoping**: a tailor in Company A cannot see Company B's orders, attendance, or products. Role-based admin routes (company settings, user management, financials) remain restricted to admin/staff as appropriate.

---

## Phase 0 — Critical auth & data-isolation bugs (fix first)

These are high-severity issues that must be fixed before or alongside the route middleware work.

### A. Authentication bugs

| # | Issue | File | Severity |
|---|---|---|---|
| 0.1 | `POST /resetpasswordpost` resets any user's password with only email/phone + new password — no OTP, token, or identity verification | `routes/web.php`, `AuthController::resetpasswordpost()` | Critical |
| 0.2 | `AuthServiceProvider` is not registered in `bootstrap/providers.php` (Laravel 12); `can:super-admin` gate is undefined | `bootstrap/providers.php`, `AuthServiceProvider.php` | Critical |
| 0.3 | `CheckSubscription` skips every role (`admin`, `customer`, `staff`, `artisan`, `tailor`) — effectively a no-op | `app/Http/Middleware/CheckSubscription.php` | High |
| 0.4 | `POST /payment/webhook` is inside `check.auth` + `auth` + CSRF — external Razorpay callbacks cannot reach it | `routes/web.php` | High |
| 0.5 | Google OAuth logs in inactive users, creates users without `company_id`/`role`, overwrites passwords on every login | `Auth\GoogleController::callback()` | High |

### B. Multi-tenant / data isolation bugs

| # | Issue | File | Severity |
|---|---|---|---|
| 0.6 | `AccountController` hardcodes `Account::firstOrCreate(['id' => 1])` — all companies share and mutate Company 1's cash balance | `app/Http/Controllers/AccountController.php` | Critical |
| 0.7 | 9 models lack `BelongsToCompany` (`TenantScope`): `Account`, `Attendance`, `CustomerGroup`, `CustomerCommunication`, `SalaryPayment`, `StaffSalary`, `Invoice`, `PaymentTransaction`, `Subscription` | `app/Models/*.php` | Critical |
| 0.8 | `exists:` validation rules (`exists:users,id`, `exists:products,id`, etc.) not scoped by `company_id` — cross-company ID injection | FormRequests, controllers | High |
| 0.9 | `company_user` pivot has `role` column, but `CompanyController::switch()` only updates `users.company_id` without resolving role on target company or checking `$company->is_active` | `app/Http/Controllers/CompanyController.php` | High |

### C. Controller authorization bugs

| # | Issue | File | Severity |
|---|---|---|---|
| 0.10 | `ReportController` lets `tailor` and `artisan` view P&L, Balance Sheet, Trial Balance, Day Book, customer/staff balances | `app/Http/Controllers/ReportController.php` | High |
| 0.11 | `SubscriptionController` lets `staff`, `tailor`, `artisan` cancel subscriptions or toggle auto-renew | `app/Http/Controllers/SubscriptionController.php` | High |
| 0.12 | `PaymentController` only checks `auth` — any customer can call `POST /payment/initiate`; `success`/`callback` don't check `company_id` | `app/Http/Controllers/PaymentController.php` | High |
| 0.13 | `UserController::showLedger()` and `printLedger()` have no authorization — any user can view/print any ledger | `app/Http/Controllers/Auth/UserController.php` | High |
| 0.14 | `NotificationController::markAsRead()` doesn't check `$notification->user_id === Auth::id()` | `app/Http/Controllers/NotificationController.php` | High |
| 0.15 | `OrderController` missing role/ownership checks on `create`, `store`, `show`, `print`, `edit`, `update`, `destroy`, `updateStatus`, `getItems`, `markPartialDelivery`, `markFullyDelivered`, `loadPreviousMeasurements`, `getAllPreviousMeasurements` | `app/Http/Controllers/OrderController.php` | High |
| 0.16 | `AttendanceController::store()` allows `customer` role to submit attendance; `bulkStore()`/`bulkMonthStore()` have no admin check | `app/Http/Controllers/AttendanceController.php` | High |
| 0.17 | `PayrollController` allows any role to view all staff salaries, call `updateSalary`, `postSalary`, `payslip($id)` (only checks `company_id`, not `user_id` or admin role) | `app/Http/Controllers/PayrollController.php` | High |
| 0.18 | `CustomerCommunicationController` never invokes `CustomerCommunicationPolicy`; no ownership check on `update`/`destroy` | `app/Http/Controllers/Api/CustomerCommunicationController.php` | High |
| 0.19 | `SyncController::syncAll()` and `WhatsAppController` allow any authenticated role (including `customer`) to dump company data or send messages | `app/Http/Controllers/Api/SyncController.php`, `WhatsAppController.php` | High |
| 0.20 | `UserPolicy::createCustomer()` unconditionally returns `allow()` and isn't called in `storeCustomer()` | `app/Policies/UserPolicy.php` | Medium |

### D. Broken / orphaned routes

| # | Issue | File | Severity |
|---|---|---|---|
| 0.21 | `POST /notifications/mark-as-read` points to `NotificationController@markAsReadApi` — method does not exist | `routes/web.php` | Medium |
| 0.22 | `POST /accounts/show` points to `AccountController@show` — method does not exist | `routes/web.php` | Medium |
| 0.23 | `GET /super-admin/plans/{plan}` (`SubscriptionPlanController@show`) — `show()` method missing on controller | `routes/web.php`, `SubscriptionPlanController.php` | Medium |
| 0.24 | `CustomerController.php` is unreferenced in `routes/` — orphaned | `app/Http/Controllers/CustomerController.php` | Low |
| 0.25 | `routes/api.php` uses `auth` middleware instead of `check.auth` / `auth:sanctum` — non-JSON clients get redirected to `/login` instead of `401` | `routes/api.php` | Medium |
| 0.26 | `FinancialController` (`ledger`, `storeReceipt`, `storePayment`, `updateReceipt`, `updatePayment`) splits `Type:ID` strings (`explode(':', ...)`) without validating format or verifying `company_id` ownership — cross-company ledger/journal injection | `app/Http/Controllers/FinancialController.php` | High |
| 0.27 | `CustomerCommunicationController` is registered in **both** `routes/web.php` and `routes/api.php`; both entry points need consistent auth/company/policy guards | `routes/web.php`, `routes/api.php` | High |
| 0.28 | Suspended users (`users.is_active = false`) and suspended companies (`companies.is_active = false`) keep active sessions because `check.auth` does not verify `is_active` | `app/Http/Middleware/RedirectIfNotAuthenticated.php` | High |
| 0.29 | Global `unique:` validation on `products.name`, `measurements.name`, and `customer_groups.name` blocks other companies from using common names | `ProductController`, `MeasurementController`, `CustomerGroupController` | Medium |
| 0.30 | `OrderController::store()` / `customerStore()` compute `max('order_number')` globally instead of per `company_id`; `handleOrderStatusNotifications()` queries `User::where('role', 'admin')->first()` without `company_id` | `app/Http/Controllers/OrderController.php` | Medium |
| 0.31 | `UserController::update()` skips stripping `role`/`is_active` when `auth()->id() === $user->id`, relying solely on `UpdateUserRequest`; `routes/web.php` uses `Password::` without importing the `Password` facade | `Auth\UserController.php`, `routes/web.php` | Medium |
| 0.32 | `NotificationController::getNotificationsApi()` calls `route('orders.show', $notification->order_id)` even when `order_id` is `null` (e.g., subscription reminders), throwing `UrlGenerationException` | `app/Http/Controllers/NotificationController.php` | Low |

---

## 2. Middleware strategy

Add/reuse these middleware aliases in `bootstrap/app.php`:

| Middleware | Purpose |
|---|---|
| `check.auth` | Already exists: requires login **and** verifies `auth()->user()->is_active` (logs out suspended users). Keep for all authenticated routes. |
| `company.active` | **New:** Requires a valid, active `company_id` for the user (see fallback policy below). |
| `company.member` | **New:** For routes bound to a specific company ID (route parameter or model), verifies the authenticated user belongs to that company (or is super admin). |
| `role.admin` | **New:** Requires `role === 'admin'` on the active company (or `is_super_admin` when managing an active company). |
| `role.staff` | **New:** Requires `role` in `['admin', 'staff']` on the active company (or `is_super_admin`). |
| `super.admin` | Already exists: requires `is_super_admin`. Keep for `/super-admin/*`. |

### Missing / Inactive `company_id` Fallback Policy (`company.active`)

Never silently fall back to `company_id = 1` (remove hardcoded `?? 1` fallbacks in `PayrollController`, `AttendanceController`, `NotificationService`, and `AuthController::register`). Instead, when `auth()->user()->company_id` is missing, deleted, or belongs to an inactive company:

1. **Super Admin (`is_super_admin = true`):**
   - `/super-admin/*`, `POST /company/switch/{company}`, and `/logout` remain accessible outside `company.active`.
   - If a super admin visits a company-scoped business route with no active `company_id`, redirect to `route('super_admin.companies.index')` with an info flash (`"Select a company to manage first."`).
2. **Regular User (`!is_super_admin`):**
   - Query active companies via `company_user` (`$user->companies()->where('companies.is_active', true)->get()`):
     - **Exactly 1 active company:** Auto-assign `company_id` to that company (and sync role from `company_user.role` if set) and continue seamlessly.
     - **Multiple active companies:** Redirect to a company-selection view (allowing `POST /company/switch/{company}` and `/logout` outside `company.active` to prevent redirect loops).
     - **0 active companies (unassigned or all companies suspended):** Log the user out, invalidate the session, and redirect to `/login` with `"No active company is assigned to your account. Please contact support."`

**Route grouping pattern:**

```php
Route::middleware(['check.auth'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/company/switch/{company}', [CompanyController::class, 'switch'])->name('company.switch');
});

Route::middleware(['check.auth', 'company.active'])->group(function () {
    // Self-service routes (active-company users, scoped by controller/policy)
    Route::prefix('my-profile')->group(...);

    // Staff + Admin routes (e.g., Order -> Add Customer modal, order ops, communications)
    Route::middleware(['role.staff'])->group(function () {
        Route::post('/customer', [UserController::class, 'storeCustomer'])->name('customers.store.simple');
        // ...
    });

    // Admin-only company routes
    Route::middleware(['role.admin'])->group(function () {
        // ...
    });
});
```

---

## 3. Route protection plan by area

### A. Public / guest (keep as-is, minus insecure legacy reset)
- Landing (`/`), trial signup, legal pages (`/privacy-policy`, `/terms-of-service`, `/legal-notice`, `/cookie-policy`, `/contact`), health check (`/health`)
- Login, register, business register, token-based password reset (`/forgot-password`, `/reset-password/{token}`, `/reset-password`), Google OAuth (enforce `is_active` check)
- **Remove** unverified `/resetpassword` and `/resetpasswordpost` (`0.1`)

### B. Authenticated without active-company requirement (`check.auth`)
- `POST /logout`
- `POST /company/switch/{company}` — checks active company membership or super admin; syncs active role from `company_user.role`

### C. Authenticated self-service (`check.auth`, `company.active`)
- `GET /dashboard` — scoped to active company and user role
- `POST /api/fcm-token` — updates own FCM token only
- `GET|PUT /my-profile/{user}` — own profile only (`UserPolicy::view`/`update`, stripping `role`/`is_active`/`is_super_admin`/`companies` for non-admins)
- `GET /notifications/*`, `POST /notifications/read-all`, `GET /notifications/read/{id}` — own notifications only (`$notification->user_id === Auth::id()`)
- `GET /orders/customer-create`, `POST /orders/customer-store` — `customer` role only
- `GET /orders`, `GET /orders/{order}`, `GET /orders/{order}/print`, `GET /orders/measurements/{user}`, `GET /orders/measurements/{user}/all` — customers see/print only own orders & own measurements; tailors/artisans see only assigned orders; staff/admin see active company orders
- `POST /orders/{order}/updatestatus`, `POST /orders/{order}/assign` — admin/staff/tailor/artisan per transition rules (tailor may assign only to artisan; customer forbidden)
- `GET /attendance`, `GET /attendance/self`, `POST /attendance/self-store` — `staff`/`tailor`/`artisan` self-attendance (customers forbidden; admins see all)
- `GET /payroll/payslip/{id}` — `admin` for any company staff, or `staff`/`tailor`/`artisan` for own payslip only
- `GET /users/{user}/ledger`, `GET /users/{user}/ledger/print` — own ledger for self, or `admin`/`staff` for company users
- `GET /api/sync-all` — active-company & role-scoped offline sync (`admin`: full company + financial; `staff`: operational orders/customers/products/measurements; `tailor`/`artisan`: products/measurements + assigned orders only; `customer`: products/measurements + own orders only)

### D. Staff + Admin (`check.auth`, `company.active`, `role.staff`)
- `POST /customer` (`customers.store.simple`) — Order → Add Customer modal; creates `customer` role only
- `GET /orders/create`, `POST /orders/store`, `GET /orders/{order}/edit`, `POST /orders/{order}/update`, `POST /orders/{order}/approve`, `POST /orders/{order}/reject`, `GET /orders/{order}/items`, `POST /orders/{order}/partial-delivery`, `POST /orders/{order}/mark-delivered`
- `GET /products`, `GET /products/{product}`, `GET /measurements` — read access for order creation
- `GET|POST|PUT|DELETE /customers/{customer}/communications` & `/api/customers/{customer}/communications` — company-scoped + `CustomerCommunicationPolicy`
- `POST /api/whatsapp/send`, `/send-template`, `GET /phone-number-info`, `/message-status/{messageId}` — staff/admin only

### E. Company Admin only (`check.auth`, `company.active`, `role.admin`)
- `GET|PUT /company/settings`
- `GET|POST|PUT|DELETE /users/*`, `POST /users/{user}/restore`, `DELETE /users/{user}/force-delete` — scoped to active company (user list/management; `is_super_admin` & `companies[]` restricted to super admin)
- `GET /products/create`, `POST /products/store`, `GET /products/{product}/edit`, `POST /products/{product}/update`, `DELETE /products/{product}`, `POST /products/{product}/designs/delete`
- `GET /measurements/create`, `POST /measurements`, `GET /measurements/{measurement}/edit`, `PUT|PATCH /measurements/{measurement}`, `DELETE /measurements/{measurement}`
- `GET|POST|PUT|DELETE /customer_groups/*`
- `DELETE /orders/{order}`
- `GET|POST|PUT|DELETE /accounts/*`, `/financial/*`
- `POST /attendance/store`, `POST /attendance/bulk`, `POST /attendance/bulk-month`
- `GET /payroll`, `POST /payroll/update-salary`, `POST /payroll/post`, `DELETE /payroll/delete/{id}`
- `GET /reports/*` — active company only
- `GET|POST /subscription/*`, `POST /payment/initiate`, `GET /payment/success/{invoice}`, `GET /payment/callback`, `GET /payment/invoice/{invoice}/download` — active company only

### F. Super Admin only (`check.auth`, `super.admin`)
- `/super-admin/*` — fix `can:super-admin` gate (`0.2`) and remove/implement missing `plans.show` (`0.23`)

### G. External Webhooks (public, CSRF-exempt, signature-verified)
- `GET|POST /api/whatsapp/webhook` — verify Meta `X-Hub-Signature-256` with `services.whatsapp.app_secret`
- `POST /payment/webhook` — move outside `check.auth`/`auth`/CSRF (`0.4`); verify Razorpay signature

---

## 4. Controller / policy changes

1. **UserPolicy** — add company scoping:
   - `viewAny`, `create`, `update`, `delete`, `restore`, `forceDelete` should verify the target user belongs to the active company unless the actor is super admin.
   - `view`, `update` on own profile should allow self regardless of company.

2. **AuthServiceProvider** — the global `Gate::before` admin bypass must not grant cross-company access. Admins bypass role checks only within their own company; super admins bypass everywhere.

3. **UserController::storeCustomer** — add admin/staff authorization before creating a customer.

4. **Financial, Account, Product, Measurement, CustomerGroup, Order, Attendance, Payroll controllers** — add role checks and scope all queries to `auth()->user()->company_id`. Reject route-model-bound resources that belong to another company.

5. **CompanyController::switch** — keep existing membership check; ensure switching updates the active company context used by `company.active` middleware.

---

## 5. Implementation phases

| Phase | Work | Verification |
|---|---|---|
| **0** | Fix critical auth & data-isolation bugs (Phase 0 table above) | Auth flows work; no cross-company data leakage |
| 1 | Create `company.active`, `company.member`, `role.admin`, `role.staff` middleware; register aliases | Middleware loads without errors |
| 2 | Protect `/super-admin/*` (already done) and public exceptions | Route list shows correct middleware |
| 3 | Protect company settings, users, products, measurements, customer groups | Admin-only routes return 403 for non-admins |
| 4 | Protect orders, accounts, financials, attendance, payroll, reports, subscription, payment | Role-scoped routes return 403 for unauthorized roles |
| 5 | Protect API endpoints; scope all queries to active company | API tests pass with company-scoped data |
| 6 | Add authorization tests for guests, users, staff, admins, cross-company, super admin | Test suite green |
| 7 | Manual review of route:list output | No business route missing `check.auth` + company/role guard |

---

## 6. Testing checklist

- Guest cannot access `/dashboard`, `/users`, `/products`, `/financial`, etc.
- Authenticated non-admin cannot access admin-only routes.
- Authenticated admin of Company A cannot access users/products/orders of Company B.
- Super admin can access all companies.
- User can view/edit own profile only.
- `POST /customer` is blocked for customers, allowed for admin/staff.
- API endpoints return data scoped to the active company.
- WhatsApp webhook remains reachable without session auth.

---

## 7. Files to modify

- `bootstrap/app.php` — register new middleware aliases
- `app/Http/Middleware/` — add `CompanyActive`, `CompanyMember`, `RoleAdmin`, `RoleStaff`
- `app/Policies/UserPolicy.php` — add company scoping
- `app/Providers/AuthServiceProvider.php` — fix global admin bypass
- `routes/web.php` — regroup routes with new middleware
- `routes/api.php` — add company scope to API groups
- Controllers under `app/Http/Controllers/` — add authorization and company scoping
- `tests/` — add authorization feature/unit tests

---

## 8. Finalized Architecture Decisions

All review questions are now resolved:

1. **Authoritative active-company source (`users.company_id` vs. session):**
   - **Decision:** Keep `users.company_id` in the database as the single authoritative active-company source (not session-only), with `company_user.role` as the per-company role source of truth synced into `users.role` during `CompanyController::switch()`.
   - **Why this is better for BTMS:** `TenantScope`, `BelongsToCompany`, `NotificationService`, and API/offline sync (`/api/sync-all`) all rely on `auth()->user()->company_id` without requiring browser session state, so multi-device/PWA sync and queued notifications stay consistent. `is_super_admin` remains untouched across switches.
2. **Customer self-service orders (`/orders/customer-create`, `/orders/customer-store`):**
   - **Decision:** Keep customer self-service order submission. Orders created by customers enter `'Pending Approval'` status and require `admin`/`staff` approval (`/orders/{order}/approve` or `/orders/{order}/reject`).
3. **Role-scoped offline sync (`GET /api/sync-all`):**
   - **Decision:** Allow any active-company user to call `/api/sync-all`, strictly filtering the returned payload by their role and `company_id`:
     - **`admin`:** full active-company dataset (orders, customers, products, measurements, customer groups, tailors, accounts, CoA, journal entries, reports).
     - **`staff`:** operational dataset (customers, products, measurements, customer groups, tailors, company orders, outstanding orders) — excludes admin-only `accounts`, `financial` ledger/CoA/journal entries, and `customer_balances`.
     - **`tailor` / `artisan`:** `products`, `measurements`, assigned orders only (`assignedto` / `tailor_id = auth()->id()`), and `artisan` list (for `tailor` only) — empty `customers`, `customerGroups`, `accounts`, `financial`, `reports`.
     - **`customer`:** `products`, `measurements`, and own orders only (`user_id = auth()->id()`) — empty `customers`, `customerGroups`, `tailors`, `accounts`, `financial`, `reports`.
4. **Staff user creation:**
   - **Decision:** Staff can create **customers** from the Order → Add Customer modal (`POST /customer`, role forced to `'customer'`). Full user/staff/admin management (`/users/*`) is restricted to `role.admin`.
5. **Missing / inactive `company_id` fallback:**
   - **Decision:** Never fall back to `company_id = 1`. Auto-assign if 1 active company exists in `company_user`, redirect to company picker if >1, log out with an error if 0, and redirect super admins to `/super-admin/companies` when `company_id` is `null`.