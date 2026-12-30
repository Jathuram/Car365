# User Manual — CeylonDrive Car Rental Management System

## 1. Getting Started
Access the public website at `/`, sign in at `/login`, or register as a new customer at `/register`.

## 2. Standard End-to-End Rental Workflow
1. **Customer Registration & Verification**: Register via `/register` or `/admin/customers/create`. Upload NIC/Passport and Driving Licence documents (stored securely in private storage). A manager or rental officer verifies them in **Customers → Profile**.
2. **Search & Availability**: Use the homepage search or `/vehicles` with pickup and return dates. Only vehicles without overlapping active/confirmed bookings or blocking maintenance appear.
3. **Booking Creation**:
   - **Online**: Select vehicle → configure dates/type/add-ons (live AJAX quote) → Checkout → Confirm request (`pending`).
   - **Counter/Phone**: **Admin → Bookings → + New Booking** (supports driver assignment, delivery/collection fees, manual discounts).
4. **Confirmation & Agreement**: Open booking → **Confirm Booking** → **Generate Agreement** → save customer & staff signatures → download A4 PDF.
5. **Payments & Security Deposit**: Record advance/rental payment separately from the **Security Deposit** (never enter raw card numbers; use POS reference numbers only).
6. **Vehicle Handover (Check-Out)**: Click **Process Handover** → record starting mileage, fuel level, condition, accessories, existing damages, photos, and verify docs/payment/acknowledgement. Booking automatically becomes **Active** and vehicle becomes **Rented**.
7. **Vehicle Return (Check-In)**: Click **Process Return** → record ending mileage, fuel, condition, damages, fuel/damage/other charges, and next vehicle status (`available` or `maintenance`). Extra km and late return charges are computed automatically using the locked pricing snapshot, and the final invoice is generated.
8. **Deposit Refund**: Go to **Deposits & Refunds** → **Request Refund** → Manager/Accountant approves and processes.

## 3. Role Guides
- **Driver**: Sign in to `/driver/dashboard` to view assigned trips, start/complete trips, record mileage, and submit trip expenses.
- **Accountant / Cashier**: Use **Payments & Cashier** for daily reconciliation, reverse erroneous payments (with audit reason), manage deposits/refunds, approve expenses, and export **Reports** to Excel (`.xlsx`) or PDF.
- **Super Admin**: Manage branches, users & role permission matrix, branding/pricing/policy settings, audit logs, and secure database backups.

## 4. Scheduled Reminders
Run `php artisan rentals:send-reminders` (scheduled hourly in `routes/console.php`) to dispatch deduplicated notifications for upcoming pickups, overdue rentals, expiring insurance, revenue licences, and driver licences.
