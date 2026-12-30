# Database Design — CeylonDrive Car Rental Management System

Engine: InnoDB (`utf8mb4_unicode_ci`) on MySQL 8+ / MariaDB 11.4+ (also compatible with SQLite for unit tests).
All monetary columns use `DECIMAL(12, 2)`. Timestamps are stored in application timezone (`Asia/Colombo`).

## Table Groups

### 1. Identity, RBAC & Branches
- `roles` — id, name, slug (unique), description, is_system
- `permissions` — id, name, slug (unique), module, description
- `role_permission` — role_id, permission_id (composite PK)
- `branches` — id, name, code (unique), address, city, phone, email, manager_name, opening_hours, is_active
- `users` — id, role_id (FK), branch_id (nullable FK), name, email (unique), phone, password, avatar, is_active, last_login_at, email_verified_at, remember_token

### 2. Fleet Management
- `vehicle_categories` — id, name, slug (unique), description, default_daily_rate, default_deposit, sort_order, is_active
- `vehicles` — id, branch_id (FK), category_id (FK), registration_number (unique), name, brand, model, year, transmission, fuel_type, seats, color, chassis_number (unique), engine_number, current_mileage, daily_rate, weekly_rate, monthly_rate, hourly_rate, security_deposit, included_mileage_per_day, extra_km_rate, late_return_hourly_rate, ownership_type, owner_name, insurance_provider, insurance_policy_no, insurance_expiry, revenue_licence_no, revenue_licence_expiry, service_due_date, service_due_mileage, status (available|reserved|rented|maintenance|inactive|retired), is_featured, notes, primary_image
- `vehicle_images` — id, vehicle_id (FK), path, caption, is_primary, sort_order
- `vehicle_documents` — id, vehicle_id (FK), type, title, document_number, expiry_date, file_path (private), uploaded_by (FK)
- `vehicle_transfers` — id, vehicle_id (FK), from_branch_id (FK), to_branch_id (FK), transfer_date, reason, transferred_by (FK), received_by (nullable FK), status
- `vehicle_rates` — id, vehicle_id (FK), rate_type (hourly|daily|weekly|monthly), rate, min_duration, is_active
- `seasonal_rates` — id, name, category_id (nullable FK), vehicle_id (nullable FK), start_date, end_date, multiplier, flat_override, weekend_multiplier, priority, is_active

### 3. Customers
- `customers` — id, user_id (nullable unique FK), branch_id (nullable FK), customer_code (unique), full_name, email, phone, alternate_phone, date_of_birth, nationality, id_type (nic|passport), id_number (unique), driving_licence_no, licence_expiry, address, city, emergency_contact_name, emergency_contact_phone, photo_path (private), is_verified, is_restricted, restriction_reason, internal_notes
- `customer_documents` — id, customer_id (FK), type (nic_front|nic_back|passport|driving_licence_front|driving_licence_back|proof_of_address|other), file_path (private), original_name, mime_type, file_size, status (pending|verified|rejected), verified_by (nullable FK), verified_at, notes

### 4. Drivers
- `drivers` — id, user_id (nullable unique FK), branch_id (nullable FK), driver_code (unique), full_name, phone, email, licence_number (unique), licence_expiry, daily_rate, allowance_per_day, status (available|on_trip|off_duty|inactive), joining_date, emergency_contact, address, notes, rating_avg
- `driver_assignments` — id, driver_id (FK), booking_id (FK), vehicle_id (FK), start_at, end_at, actual_start_at, actual_end_at, start_mileage, end_mileage, allowance_amount, trip_expenses_total, status (assigned|started|completed|cancelled), notes

### 5. Reservations, Agreements, Handover & Return
- `addons` — id, name, code (unique), description, pricing_type (per_day|per_booking), price, is_active
- `bookings` — id, booking_number (unique), customer_id (FK), vehicle_id (FK), pickup_branch_id (FK), return_branch_id (FK), driver_id (nullable FK), created_by (nullable FK), booking_source (online|counter|phone), rental_type (self_drive|chauffeur), pickup_at, return_at, actual_return_at, duration_hours, duration_days, rental_amount, weekend_surcharge, seasonal_adjustment, long_term_discount, driver_charge, delivery_charge, collection_charge, addons_total, discount_amount, discount_reason, taxable_amount, tax_rate, tax_amount, total_amount, security_deposit, extra_charges_total, grand_total, paid_amount, balance_amount, pricing_snapshot (JSON), status (pending|confirmed|ready_for_pickup|active|completed|cancelled|no_show), cancellation_reason, cancelled_at, cancelled_by, extension_requested_at, requested_return_at, cancellation_requested_at, pickup_location, dropoff_location, notes, special_requests
- `booking_addons` — id, booking_id (FK), addon_id (nullable FK), name, pricing_type, unit_price, quantity, total_price
- `booking_status_histories` — id, booking_id (FK), from_status, to_status, changed_by (nullable FK), note, created_at
- `rental_agreements` — id, agreement_number (unique), booking_id (FK), template_snapshot (LONGTEXT), terms_text (LONGTEXT), customer_signature (nullable LONGTEXT), staff_signature (nullable LONGTEXT), signed_at, generated_by (nullable FK), pdf_path (private), version
- `vehicle_handovers` — id, handover_number (unique), booking_id (unique FK), vehicle_id (FK), staff_id (FK), handover_at, starting_mileage, fuel_level, overall_condition, existing_damages_notes, accessories_checklist (JSON), photos (JSON), customer_acknowledged, customer_signature (nullable LONGTEXT), staff_signature (nullable LONGTEXT), notes
- `vehicle_returns` — id, return_number (unique), booking_id (unique FK), vehicle_id (FK), staff_id (FK), returned_at, ending_mileage, fuel_level, overall_condition, new_damages_notes, accessories_checklist (JSON), photos (JSON), km_driven, allowed_km, extra_km, extra_km_charge, late_hours, late_return_charge, fuel_charge, damage_charge, other_charges, total_additional_charges, deposit_held, deposit_deducted, deposit_refundable, next_vehicle_status (available|maintenance), notes
- `vehicle_inspections` — id, vehicle_id (FK), booking_id (nullable FK), stage (handover|return|routine), inspected_by (FK), inspected_at, exterior_status, interior_status, tires_status, lights_status, engine_status, checklist (JSON), notes
- `vehicle_damages` — id, vehicle_id (FK), booking_id (nullable FK), handover_id (nullable FK), return_id (nullable FK), reported_by (FK), stage (existing|new|maintenance), location, severity (minor|moderate|major), description, estimated_cost, photo_path, is_resolved, resolved_at

### 6. Financials (Payments, Invoices, Deposits, Refunds)
- `payment_methods` — id, name, code (unique), instructions, requires_reference, is_active, sort_order
- `invoices` — id, invoice_number (unique), booking_id (FK), customer_id (FK), branch_id (FK), type (proforma|rental|final|credit_note), issue_date, due_date, subtotal, discount_amount, tax_rate, tax_amount, total_amount, paid_amount, balance_amount, deposit_note_amount, status (unpaid|partially_paid|paid|void|refunded), notes, created_by (nullable FK)
- `invoice_items` — id, invoice_id (FK), description, category, quantity, unit_price, line_total
- `payments` — id, receipt_number (unique), booking_id (FK), invoice_id (nullable FK), customer_id (FK), branch_id (FK), payment_method_id (nullable FK), method_code, payment_type (advance|rental|balance|deposit|extra_charge), amount, reference_number, paid_at, status (completed|pending_reversal|reversed), received_by (FK), reversal_reason, reversed_by (nullable FK), reversed_at, notes
- `security_deposits` — id, booking_id (unique FK), customer_id (FK), branch_id (FK), required_amount, collected_amount, deducted_amount, refunded_amount, status (pending|held|partially_refunded|refunded|forfeited), notes
- `refunds` — id, refund_number (unique), booking_id (FK), customer_id (FK), branch_id (FK), payment_id (nullable FK), security_deposit_id (nullable FK), type (deposit_refund|booking_cancellation|overpayment|reversal), amount, method_code, reference_number, reason, status (pending|approved|processed|rejected), requested_by (FK), approved_by (nullable FK), processed_by (nullable FK), processed_at, notes

### 7. Maintenance & Expenses
- `suppliers` — id, name, contact_person, phone, email, address, category, tax_no, is_active, notes
- `maintenance_records` — id, reference_no (unique), vehicle_id (FK), branch_id (FK), supplier_id (nullable FK), type (preventive|scheduled|repair|inspection|accident), title, description, start_at, end_at, mileage_at_service, labor_cost, parts_cost, total_cost, invoice_no, status (scheduled|in_progress|completed|cancelled), block_bookings, created_by (nullable FK), completed_at
- `maintenance_schedules` — id, vehicle_id (FK), title, interval_type (date|mileage|both), interval_days, interval_km, next_due_date, next_due_mileage, last_completed_at, last_completed_mileage, reminder_days_before, reminder_km_before, is_active
- `expense_categories` — id, name, code (unique), description, is_active
- `expenses` — id, expense_number (unique), category_id (FK), branch_id (FK), vehicle_id (nullable FK), driver_id (nullable FK), supplier_id (nullable FK), title, description, amount, expense_date, payment_method, reference_no, attachment_path (private), status (pending|approved|rejected), recorded_by (FK), approved_by (nullable FK), approved_at

### 8. Engagement, Notifications, Settings & Audit
- `notifications` — id (UUID), type, notifiable_type, notifiable_id, data (TEXT), read_at, created_at (Laravel standard)
- `notification_logs` — id, dedup_key (unique), channel (database|mail|log), event_type, recipient_email, subject, payload (JSON), sent_at
- `reviews` — id, booking_id (nullable FK), customer_id (FK), vehicle_id (FK), rating (1-5), comment, is_approved, is_featured
- `support_tickets` — id, ticket_number (unique), customer_id (FK), booking_id (nullable FK), subject, message, priority (low|normal|high|urgent), status (open|in_progress|resolved|closed), assigned_to (nullable FK), admin_reply, replied_at
- `settings` — id, group, key (unique), value (LONGTEXT), type (string|text|boolean|integer|decimal|json)
- `audit_logs` — id, user_id (nullable FK), action, module, auditable_type, auditable_id, old_values (JSON), new_values (JSON), ip_address, user_agent, description, created_at
- `backup_logs` — id, filename (unique), disk, file_size, status (completed|failed), created_by (nullable FK), notes, created_at
