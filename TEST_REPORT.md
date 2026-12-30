# Test Report — CeylonDrive Car Rental Management System

**Date**: 2026-12-28
**Environment**: PHP 8.3.38 • Laravel 12.78.0 • MariaDB 11.4.9 (app DB) • SQLite `:memory:` (PHPUnit) • Node v22.14.0 • Vite 7.3.8

## 1. Automated PHPUnit Test Results
Command: `php artisan test --compact`
- **Total**: 14 passed, 0 failed (**81 assertions**)
- **Duration**: 13.69s

| Test Case | Status | Coverage |
|-----------|--------|----------|
| `ExampleTest::test_the_application_returns_a_successful_response` | PASS | Homepage HTTP 200 |
| `CarRentalSystemTest::test_public_pages_load_successfully` | PASS | `/`, `/vehicles`, `/about`, `/contact`, `/faq`, `/terms`, `/privacy`, `/login`, `/register` |
| `CarRentalSystemTest::test_authentication_and_customer_registration` | PASS | Registration auto-creates Customer profile, logout, login |
| `CarRentalSystemTest::test_role_permissions_enforce_backend_authorization` | PASS | Customer/Driver blocked from `/admin`; Officer blocked from Settings/Backups/Users; Accountant & Admin allowed |
| `CarRentalSystemTest::test_admin_can_create_vehicle` | PASS | Fleet CRUD persistence |
| `CarRentalSystemTest::test_pricing_engine_calculates_tiers_addons_seasonal_and_deposits` | PASS | Daily, weekly, monthly tiers, seasonal multiplier, driver fee, add-ons, deposit excluded from rental revenue |
| `CarRentalSystemTest::test_double_booking_and_driver_conflict_are_prevented` | PASS | Overlapping reservation blocked via transactional locking |
| `CarRentalSystemTest::test_driver_conflict_is_prevented_on_second_vehicle` | PASS | Driver double-assignment blocked |
| `CarRentalSystemTest::test_maintenance_period_blocks_overlapping_bookings` | PASS | Maintenance record blocks bookings inside window |
| `CarRentalSystemTest::test_complete_end_to_end_rental_workflow_with_payments_handover_return_and_refund` | PASS | Booking → Advance + Separate Deposit → Rejects raw card # → Handover → Return (extra km + late fees + fuel) → Final Invoice → Agreement/Handover/Return/Invoice/Receipt PDFs → Reports HTML/Excel/PDF exports |
| `CarRentalSystemTest::test_extension_and_cancellation_workflow` | PASS | Reschedule/extend recalculates price; cancellation updates status |
| `CarRentalSystemTest::test_customer_document_upload_validation_and_private_access` | PASS | Rejects `.php`, accepts `.pdf` into private storage |
| `CarRentalSystemTest::test_backup_service_writes_private_sql_dump` | PASS | SQL backup generated inside private `local` disk |
| `Unit\ExampleTest::test_that_true_is_true` | PASS | Baseline |

## 2. Build, Route & Scheduler Verification
- `php artisan migrate --force` (MariaDB `car_rental_system`): **PASS** (10 migration files, 40+ tables created cleanly)
- `php artisan db:seed --force`: **PASS** (Roles, Permissions, Settings, Catalogs, 3 Branches, 12 Vehicles, 7 Customers, 3 Drivers, Bookings, Payments, Maintenance, Expenses, Reviews, Tickets)
- `php artisan route:list --except-vendor`: **PASS** (137 routes)
- `npm.cmd run build`: **PASS** (`app-_e3T5kl3.css` 64.92 kB, `app-J89crVf7.js` 344.75 kB in 3.08s)
- `php artisan rentals:send-reminders` deduplication: **PASS** (Run 1: `5 new alert(s) sent`, Run 2: `0 new alert(s) sent`)

## 3. Live Browser QA Verification (`http://127.0.0.1:8010`)
- **Public Homepage (`/`)**: HTTP 200, 6/6 featured vehicle SVG images loaded, 0 console errors, category pills cleanly positioned at bottom-left, 0 horizontal overflow at `375px`, `768px`, `1024px`, and `1440px`.
- **Fleet Catalog (`/vehicles`)**: HTTP 200, 12/12 vehicle images loaded, 0 console errors, 0 failed network requests.
- **Vehicle Detail & Live Quote (`/vehicles/1`)**: HTTP 200, live `/api/quote` populates itemized breakdown (`LKR 19,000.00` base + `LKR 2,850.00` seasonal = `LKR 21,850.00`, deposit `LKR 35,000.00` separate), 0 console errors, single clean right-edge `<select>` chevron (`37.33px` height), 0 horizontal overflow across all 4 viewports.
- **Admin Login & Dashboard (`/admin`)**: Signed in as `admin@ceylondrive.lk`. Real KPI cards, Chart.js Revenue vs Expenses bar chart, Fleet Status doughnut chart, Recent Bookings table, and Compliance Alerts rendered cleanly. 0 console errors, 0 horizontal overflow at `375px` (`368.67px <= 375px`) and `1440px` (`1433.33px <= 1440px`). All LKR amounts stay cleanly on one line on mobile.
- **All 19 Admin Module Routes**: All returned **HTTP 200** with 0 PHP/Blade errors and 0 failed network requests:
  `/admin/vehicles`, `/admin/pricing`, `/admin/branches`, `/admin/customers`, `/admin/bookings`, `/admin/bookings/calendar`, `/admin/agreements`, `/admin/drivers`, `/admin/maintenance`, `/admin/payments`, `/admin/invoices`, `/admin/deposits`, `/admin/expenses`, `/admin/reports?report=vehicle_profit`, `/admin/support`, `/admin/users`, `/admin/settings`, `/admin/audit-logs`, `/admin/backups`.

## 4. Defects Found & Fixed
1. **Pricing Engine Sub-Second Rounding Bug**: Fixed `Carbon::diffInMinutes()` drift in `app/Services/PricingService.php` using `diffInSeconds()` with 5-second tolerance.
2. **Default `ExampleTest.php`**: Added `RefreshDatabase` for SQLite in-memory tests.
3. **OneDrive `ReadOnly` Flag**: Cleared Windows ReadOnly attribute on `bootstrap/cache` and `storage`.
4. **Port-Independent Vehicle Images**: Normalized seeded image URLs to relative `images/vehicles/*.svg`.
5. **Alpine.js Null Quote Errors**: Wrapped live quote breakdown blocks in `<template x-if="quote ...">` in `vehicle-show.blade.php` and `admin/bookings/create.blade.php`.
6. **Category Pill Overlap**: Moved category pill badge to bottom-left of vehicle card images in `home.blade.php` and `fleet.blade.php`.
7. **Admin KPI Truncation & Mobile Wrapping**: Updated `stat-card.blade.php` and `admin/dashboard.blade.php` responsive grids and labels (`whitespace-nowrap` on values, single-column primary KPIs on mobile).
8. **Duplicate Native `<select>` Arrow**: Added `appearance: none !important` and `select.form-input::picker-icon { display: none; }` with custom SVG chevron in `resources/css/app.css`.
