# CeylonDrive — Complete Car Rental Management System

A full-stack, commercial-grade **Car Rental Management System** built with **Laravel 12**, **PHP 8.3**, **MariaDB / MySQL**, **Blade**, **Tailwind CSS v4**, **Alpine.js**, **Chart.js**, **DomPDF**, **OpenSpout**, and **Vite**.

- **Default Currency**: `LKR` (configurable)
- **Default Timezone**: `Asia/Colombo` (configurable)
- **Theme**: Primary `#14213D`, Accent `#FCA311`, Background `#F5F7FA`

## Features (M01–M19)
- Role-based Auth & Security (Super Admin, Manager, Rental Officer, Accountant/Cashier, Driver, Customer) with backend policy/permission/middleware enforcement
- Real-time Executive Admin Dashboard with Chart.js revenue vs expenses & fleet status charts, date/branch filters, compliance alerts
- Complete Fleet Management (vehicles, categories, galleries, private compliance docs, branch transfers, availability calendar)
- Customer Management with NIC/Passport/Licence private storage, duplicate checks, verification, and restriction control
- Transactional Reservation Engine with `lockForUpdate()` double-booking & maintenance conflict prevention
- Server-side Pricing Engine (hourly, daily, weekly, monthly, seasonal, weekend, long-term discounts, driver, add-ons, delivery/collection, discounts, tax, separate refundable security deposit, JSON snapshot)
- Rental Agreements, Vehicle Handover (Check-Out), and Vehicle Return (Check-In) with auto extra-km/late-return settlement & A4 PDF reports
- Payments, Invoices, Receipts (A4 PDF), Security Deposit Ledger, Refunds, Reversals, and Daily Cashier Summary
- Driver Management & Driver Trip Portal (preventing conflicting assignments)
- Vehicle Maintenance, Preventive Schedules, Suppliers & Expenses
- 12+ Reports with Date/Branch/Vehicle filters, Print, A4 PDF export, and Excel (`.xlsx`) export
- Public Customer Website & Customer Portal (home, fleet search, vehicle details with live AJAX quote, checkout, confirmation, about, contact, FAQ, terms, privacy, bookings, invoices, docs, reviews, support, WhatsApp)
- Deduplicated Scheduled Notifications (`rentals:send-reminders`), Configurable Settings, Audit Logs & Private Database Backups

## Quick Start (Local Development)

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# Create MySQL/MariaDB database `car_rental_system` and update .env
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Local URL: `http://127.0.0.1:8000`

### Development Demo Accounts
> Change or remove demo accounts before production deployment.

| Role | Email | Password |
|------|-------|----------|
| Super Administrator | `admin@ceylondrive.lk` | `Admin@12345` |
| Manager | `manager@ceylondrive.lk` | `Manager@12345` |
| Rental Officer | `officer@ceylondrive.lk` | `Officer@12345` |
| Accountant / Cashier | `accountant@ceylondrive.lk` | `Account@12345` |
| Driver | `driver@ceylondrive.lk` | `Driver@12345` |
| Customer | `customer@ceylondrive.lk` | `Customer@12345` |

## Documentation
- [SYSTEM_REQUIREMENTS.md](SYSTEM_REQUIREMENTS.md)
- [DATABASE_DESIGN.md](DATABASE_DESIGN.md)
- [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md)
- [DEVELOPMENT_PROGRESS.md](DEVELOPMENT_PROGRESS.md)
- [USER_MANUAL.md](USER_MANUAL.md)
- [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md)
- [TEST_REPORT.md](TEST_REPORT.md)
- [CHANGELOG.md](CHANGELOG.md)
