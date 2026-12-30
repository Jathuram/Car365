<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendRentalReminders extends Command
{
    protected $signature = 'rentals:send-reminders';
    protected $description = 'Dispatch deduplicated in-app and mail/log reminders for pickups, returns, overdue rentals, maintenance, and expiries.';

    public function handle(): int
    {
        $staff = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['super_admin', 'manager', 'rental_officer']))
            ->where('is_active', true)->get();
        $todayKey = now()->format('Y-m-d');
        $sent = 0;

        // Upcoming pickups (next 24h)
        foreach (Booking::with(['customer.user', 'vehicle'])->whereIn('status', ['confirmed', 'ready_for_pickup'])
            ->whereBetween('pickup_at', [now(), now()->addHours(24)])->get() as $b) {
            $recipients = $b->customer?->user ? $staff->push($b->customer->user) : $staff;
            if (NotificationService::sendOnce("pickup_reminder:{$b->id}:{$todayKey}", 'upcoming_pickup',
                "Upcoming Pickup: {$b->booking_number}",
                "{$b->vehicle?->name} pickup scheduled at {$b->pickup_at->format('d M Y H:i')}",
                route('admin.bookings.show', $b), $recipients, $b->customer?->email)) {
                $sent++;
            }
        }

        // Upcoming returns (next 24h)
        foreach (Booking::with(['customer.user', 'vehicle'])->where('status', 'active')
            ->whereBetween('return_at', [now(), now()->addHours(24)])->get() as $b) {
            $recipients = $b->customer?->user ? $staff->push($b->customer->user) : $staff;
            if (NotificationService::sendOnce("return_reminder:{$b->id}:{$todayKey}", 'upcoming_return',
                "Upcoming Return: {$b->booking_number}",
                "{$b->vehicle?->registration_number} is due back on {$b->return_at->format('d M Y H:i')}.",
                route('admin.bookings.show', $b), $recipients, $b->customer?->email)) {
                $sent++;
            }
        }

        // Pending payments on confirmed/active bookings
        foreach (Booking::with(['customer.user', 'vehicle'])
            ->whereIn('status', ['confirmed', 'ready_for_pickup', 'active'])
            ->where('balance_amount', '>', 0)->get() as $b) {
            if (NotificationService::sendOnce("pending_pay:{$b->id}:{$todayKey}", 'pending_payment',
                "Pending Payment: {$b->booking_number}",
                "Balance of " . money($b->balance_amount) . " due from {$b->customer?->full_name}.",
                route('admin.bookings.show', $b), $staff, $b->customer?->email)) {
                $sent++;
            }
        }

        // Preventive maintenance schedule reminders
        foreach (\App\Models\MaintenanceSchedule::with('vehicle')->where('is_active', true)->get() as $ms) {
            $dateDue = $ms->next_due_date && $ms->next_due_date->lessThanOrEqualTo(now()->addDays($ms->reminder_days_before ?: 14));
            $kmDue = $ms->next_due_mileage && $ms->vehicle && ($ms->vehicle->current_mileage + ($ms->reminder_km_before ?: 500) >= $ms->next_due_mileage);
            if ($dateDue || $kmDue) {
                if (NotificationService::sendOnce("maint_sched:{$ms->id}:{$todayKey}", 'maintenance_reminder',
                    "Service Reminder: {$ms->vehicle?->registration_number}",
                    "{$ms->title} due soon" . ($ms->next_due_date ? " ({$ms->next_due_date->format('d M Y')})" : '') . '.',
                    route('admin.maintenance.index', ['vehicle_id' => $ms->vehicle_id]), $staff)) {
                    $sent++;
                }
            }
        }

        // Overdue rentals
        foreach (Booking::with(['customer.user', 'vehicle'])->where('status', 'active')->where('return_at', '<', now())->get() as $b) {
            if (NotificationService::sendOnce("overdue:{$b->id}:{$todayKey}", 'overdue_rental',
                "OVERDUE Rental: {$b->booking_number}",
                "{$b->vehicle?->registration_number} was due back on {$b->return_at->format('d M Y H:i')}.",
                route('admin.bookings.show', $b), $staff, $b->customer?->email)) {
                $sent++;
            }
        }

        // Insurance / licence / service expiry (within 30 days)
        foreach (Vehicle::whereDate('insurance_expiry', '<=', now()->addDays(30))->get() as $v) {
            if (NotificationService::sendOnce("insurance_exp:{$v->id}:{$todayKey}", 'insurance_expiry',
                "Insurance Expiring: {$v->registration_number}",
                "Policy expires on {$v->insurance_expiry->format('d M Y')}.",
                route('admin.vehicles.show', $v), $staff)) {
                $sent++;
            }
        }

        foreach (Vehicle::whereDate('revenue_licence_expiry', '<=', now()->addDays(30))->get() as $v) {
            if (NotificationService::sendOnce("rev_lic_exp:{$v->id}:{$todayKey}", 'licence_expiry',
                "Revenue Licence Expiring: {$v->registration_number}",
                "Licence expires on {$v->revenue_licence_expiry->format('d M Y')}.",
                route('admin.vehicles.show', $v), $staff)) {
                $sent++;
            }
        }

        foreach (Driver::whereDate('licence_expiry', '<=', now()->addDays(30))->get() as $d) {
            if (NotificationService::sendOnce("driver_lic_exp:{$d->id}:{$todayKey}", 'licence_expiry',
                "Driver Licence Expiring: {$d->full_name}",
                "Licence {$d->licence_number} expires on {$d->licence_expiry->format('d M Y')}.",
                route('admin.drivers.show', $d), $staff)) {
                $sent++;
            }
        }

        $this->info("Reminders processed. {$sent} new alert(s) sent.");
        return self::SUCCESS;
    }
}
