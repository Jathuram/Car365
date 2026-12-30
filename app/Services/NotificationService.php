<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\NotificationLog;
use App\Models\User;
use App\Notifications\SystemAlertNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    public static function sendOnce(
        string $dedupKey,
        string $eventType,
        string $title,
        string $message,
        ?string $url,
        iterable $users,
        ?string $recipientEmail = null
    ): bool {
        if (NotificationLog::where('dedup_key', $dedupKey)->exists()) {
            return false;
        }

        $userList = collect($users)->filter()->unique('id');
        if ($userList->isNotEmpty()) {
            Notification::send($userList, new SystemAlertNotification($title, $message, $eventType, $url));
        }

        NotificationLog::create([
            'dedup_key' => $dedupKey,
            'channel' => config('mail.default') === 'log' ? 'database+log' : 'database+mail',
            'event_type' => $eventType,
            'recipient_email' => $recipientEmail,
            'subject' => $title,
            'payload' => ['message' => $message, 'url' => $url],
            'sent_at' => now(),
        ]);

        if ($recipientEmail && config('mail.default') === 'log') {
            Log::info("[NOTIFICATION:{$eventType}] To: {$recipientEmail} | {$title} - {$message}");
        }

        return true;
    }

    public static function notifyBookingEvent(Booking $booking, string $eventType): void
    {
        try {
            $booking->loadMissing(['customer.user', 'vehicle']);
            $staffUsers = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['super_admin', 'manager', 'rental_officer']))
                ->where('is_active', true)
                ->get();

            $recipients = $staffUsers;
            if ($booking->customer?->user) {
                $recipients = $recipients->push($booking->customer->user);
            }

            $labels = [
                'booking_created' => 'New Booking Created',
                'booking_confirmed' => 'Booking Confirmed',
                'booking_ready_for_pickup' => 'Vehicle Ready for Pickup',
                'booking_active' => 'Rental Started',
                'booking_completed' => 'Rental Completed',
                'booking_cancelled' => 'Booking Cancelled',
                'booking_extended' => 'Booking Schedule Updated',
                'booking_no_show' => 'Booking Marked No-Show',
            ];

            $title = ($labels[$eventType] ?? 'Booking Update') . ': ' . $booking->booking_number;
            $message = "{$booking->customer?->full_name} — {$booking->vehicle?->name} ({$booking->pickup_at?->format('d M Y H:i')})";
            $dedupKey = "{$eventType}:{$booking->id}:" . now()->format('Y-m-d-H-i-s') . ':' . uniqid();

            self::sendOnce(
                $dedupKey,
                $eventType,
                $title,
                $message,
                route('admin.bookings.show', $booking),
                $recipients,
                $booking->customer?->email
            );
        } catch (\Throwable $e) {
            Log::warning('Notification dispatch skipped: ' . $e->getMessage());
        }
    }
}
