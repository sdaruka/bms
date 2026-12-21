# CompanyController Update Plan

Target: [`app/Http/Controllers/CompanyController.php`](app/Http/Controllers/CompanyController.php)

## Implementation status

- [x] Added dedicated company settings validation.
- [x] Added explicit company scoping for staff settings.
- [x] Made company settings updates transactional.
- [x] Scoped holiday deletion to the current company.
- [x] Hardened logo filename generation and directory permissions.
- [x] Regenerated the session after company switching.
- [x] Added focused CompanyController feature tests.
- [x] Preserved attendance settings when saving the General tab.
- [x] Blocked settings access for suspended or missing active companies.
- [x] Run the feature tests successfully in an isolated SQLite test database.
- [x] Push the update to `origin/main` (commit `86962c1`).
- [ ] Manually verify production settings and company switching after an authenticated production session is available.

## 1. Define authorization rules

- Company admins can update only their active company.
- Super-admins can switch between active companies.
- Regular users can switch only to companies in their `company_user` membership.
- Staff settings must apply only to active staff in the selected company.

## 2. Create a dedicated settings request

Add an `UpdateCompanyRequest` containing validation for:

- Company details
- Attendance times
- Weekend values
- Location and radius
- Logo upload
- Holiday fields
- Staff attendance settings

Use `$request->validated()` instead of reading raw request values.

## 3. Fix company scoping

In `edit()` and `update()`:

- Load the company from the authenticated user.
- Verify that the company exists and is active.
- Scope staff queries with `where('company_id', $company->id)`.
- Validate every submitted staff ID belongs to that company.

## 4. Secure holiday operations

- Validate `delete_holiday` as an integer.
- Delete only through `$company->holidays()`.
- Prevent deleting a holiday belonging to another company.
- Consider preventing duplicate holidays for the same company and date.

## 5. Make updates transactional

Wrap these operations in `DB::transaction()`:

1. Update company details.
2. Upload or update the logo.
3. Add a holiday.
4. Delete a holiday.
5. Update staff attendance settings.

This prevents partial updates if one operation fails.

## 6. Improve logo handling

- Generate a random filename instead of using only `time()`.
- Store files through Laravel's configured storage disk.
- Delete the previous logo only after the new upload succeeds.
- Avoid `0777` directory permissions.
- Ensure the logo path is never user-controlled.

## 7. Improve company switching

For `switch()`:

- Confirm that the target company is active.
- Confirm membership or super-admin access.
- Update `company_id` and role inside a transaction.
- Regenerate the session after switching company context.
- Ensure super-admin switching has a clear role and company context.

## 8. Add feature tests

Add tests covering:

- Admin can view their own company settings.
- Staff and customers receive `403` for company settings.
- An admin cannot update another company.
- A user cannot switch to an unrelated company.
- A suspended company cannot be selected.
- Holiday deletion is company-scoped.
- Staff settings cannot update another company's users.
- Failed logo or holiday updates roll back database changes.

Existing authorization tests: [`tests/Feature/AuthorizationTest.php`](tests/Feature/AuthorizationTest.php)

## 9. Run verification

```bash
php -l app/Http/Controllers/CompanyController.php
php artisan test tests/Feature/AuthorizationTest.php
php artisan test
```

Manually test:

- `/company/settings`
- Company switching
- Holiday add/delete
- Staff attendance settings
- Logo upload and replacement

## 10. Deploy safely

1. Commit the controller, request class, and tests.
2. Push to Git.
3. Deploy the code.
4. Run migrations if any were added.
5. Clear Laravel caches:

```bash
php artisan optimize:clear
```

6. Verify company settings and company switching in production.
