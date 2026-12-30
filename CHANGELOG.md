# Changelog

## [1.0.0] — 2026-12-27
### Added
- Complete Laravel 12 Car Rental Management System (`CeylonDrive`) initialized with MariaDB/MySQL schema (40+ normalized tables).
- Full RBAC system with 6 roles (Super Admin, Manager, Rental Officer, Accountant/Cashier, Driver, Customer) and granular backend permission middleware & gates.
- All 19 operational modules (M01–M19): Auth & Security, Executive Dashboard (Chart.js), Fleet Management, Customer Management with Private Document Storage, Transactional Reservation Engine (`lockForUpdate()`), Server-Side Pricing Engine, Rental Agreements (PDF), Vehicle Handover/Return (PDF + auto settlement), Payments/Invoices/Receipts/Deposits/Refunds, Driver Portal, Maintenance & Schedules & Suppliers, Expenses, Multi-Branch Management, 12+ Reports (Excel `.xlsx` & PDF exports), Public Customer Website & Customer Portal, Deduplicated Notifications Scheduler, System Settings, Audit Logs, and Private SQL Backups.
- Local SVG vehicle artwork and responsive Tailwind CSS v4 + Alpine.js UI (`#14213D` / `#FCA311` / `#F5F7FA`).
- Comprehensive automated PHPUnit feature test suite covering authentication, permissions, pricing, double-booking prevention, maintenance blocks, end-to-end rental lifecycle, PDFs, exports, uploads, and backups.
