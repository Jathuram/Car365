# System Requirements — CeylonDrive Car Rental Management System

## 1. Purpose
A complete, production-ready Car Rental Management System built with Laravel 12, PHP 8.3, MySQL/MariaDB, Blade, Tailwind CSS, Alpine.js, Chart.js, and Vite.

## 2. Environment Baseline
- **PHP**: 8.2+ (verified: PHP 8.3.38)
- **PHP Extensions**: bcmath, ctype, curl, dom, exif, fileinfo, gd, intl, json, mbstring, openssl, pdo, pdo_mysql, pdo_sqlite, sodium, tokenizer, xml, zip
- **Composer**: 2.x (verified: 2.11.4)
- **Database**: MySQL 8+ or MariaDB 10.6+ (verified: MariaDB 11.4.9)
- **Node.js / npm**: Node 20+ (verified: Node v22.14.0)
- **Default Currency**: LKR (configurable)
- **Default Timezone**: Asia/Colombo (configurable)
- **Default Language**: English

## 3. Roles & Access Matrix
| Role | Slug | Core Access |
|------|------|-------------|
| Super Administrator | `super_admin` | Full access, branches, users, roles/permissions, settings, financial reports, audit logs, backups |
| Administrator / Manager | `manager` | Vehicles, customers, reservations, agreements, pricing, maintenance, cancel/refund approvals, operational reports |
| Rental Officer | `rental_officer` | Customers, bookings, availability, handover, returns, agreements, authorized payment recording |
| Accountant / Cashier | `accountant` | Payments, invoices, deposits, refunds, expenses, financial reports, daily cashier summary |
| Driver | `driver` | Assigned trips, trip schedules, trip status updates, mileage & trip expenses |
| Customer | `customer` | Public site, browse/search, online booking, doc uploads, booking history, invoices, agreements, extension/cancel requests, reviews, support tickets |

## 4. Functional Modules (M01–M19)
- **M01**: Authentication & Security (login, logout, registration, password reset, profile, password change, activation, RBAC, session management, rate limiting, audit log)
- **M02**: Admin Dashboard (KPIs, Chart.js analytics, recent bookings, expiry/overdue alerts, date & branch filters)
- **M03**: Vehicle & Fleet Management (CRUD, categories, galleries, documents, transfers, rates, seasonal rates, history, availability calendar)
- **M04**: Customer Management (profiles, NIC/passport, licence, private docs, duplicate detection, restricted flag, notes, balances)
- **M05**: Reservation & Booking Management (online & counter, self-drive & chauffeur, driver assignment, addons, transactional locking against overlaps & maintenance, reschedule, extend, cancel, calendar)
- **M06**: Rental Pricing Engine (hourly/daily/weekly/monthly, seasonal, weekend, long-term discounts, driver, delivery/collection, addons, extra km, late return, fuel, damage, discounts, taxes, refundable deposit, JSON snapshot)
- **M07**: Rental Agreement Management (unique numbering, terms, signatures, A4 PDF, print, download, history)
- **M08**: Vehicle Handover / Check-Out (doc/status/payment verification, mileage, fuel, condition, existing damages, photos, accessories, acknowledgement, PDF report)
- **M09**: Vehicle Return / Check-In (return time, end mileage, fuel, condition, new damages, photos, accessories, extra/late/fuel/damage charges, settlement, deposit balance, PDF report, final invoice, auto vehicle status)
- **M10**: Payment & Invoice Management (configurable methods, advance/full/partial, deposits, balances, receipts, invoices, deductions, refunds, reversals with approval, daily cashier summary, A4 PDF, no raw card/CVV storage)
- **M11**: Driver Management (profiles, licence expiry, availability, assignments, trips, rates, allowances, trip expenses, conflict prevention, performance)
- **M12**: Vehicle Maintenance (preventive/scheduled/repairs, suppliers, spare parts, history, costs, mileage/date/insurance/licence reminders, blocks bookings)
- **M13**: Expense Management (categories, attachments, branch/vehicle allocation, approval workflow, reports)
- **M14**: Branch Management (multi-branch, staff/fleet assignment, vehicle transfers, branch scoping, branch reports)
- **M15**: Reports & Analytics (18 report views with filters, pagination, print, PDF, and Excel/CSV export)
- **M16**: Customer Website (18 public & portal pages, responsive vehicle cards, search, availability, checkout, WhatsApp contact)
- **M17**: Notifications (in-app & configurable mail/log notifications, scheduled deduplicated reminders)
- **M18**: System Settings (branding, logo, address, contacts, currency, timezone, tax, policies, numbering, agreement templates, payment methods, notification toggles, WhatsApp)
- **M19**: Audit Logs & Backups (action/financial/booking/vehicle/permission audit trail, authorized private backups, history, download, restore guide)

## 5. Security & Non-Functional Requirements
- CSRF protection, XSS escaping, parameterized Eloquent/SQL queries, bcrypt password hashing
- Server-side validation via Form Requests
- Backend RBAC enforcement via Policies, Gates, and Middleware
- Branch-level data scoping for non-super-admin staff
- Private storage disk for customer IDs, licences, agreements, and database backups
- Transactional locking (`lockForUpdate()`) for concurrent booking prevention and financial updates
- Responsive UI verified at 375px, 768px, 1024px, and 1440px
- Brand theme: Primary `#14213D`, Accent `#FCA311`, Background `#F5F7FA`
