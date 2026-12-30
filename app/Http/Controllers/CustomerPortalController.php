<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CustomerDocument;
use App\Models\Invoice;
use App\Models\RentalAgreement;
use App\Models\Review;
use App\Models\SupportTicket;
use App\Services\NumberGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CustomerPortalController extends Controller
{
    protected function customer()
    {
        $customer = Auth::user()->customer;
        abort_unless($customer, 403, 'No customer profile linked to this account.');
        return $customer;
    }

    public function dashboard()
    {
        $customer = $this->customer();
        $activeBookings = $customer->bookings()->with(['vehicle', 'pickupBranch'])->whereIn('status', ['pending', 'confirmed', 'ready_for_pickup', 'active'])->latest()->get();
        $recentBookings = $customer->bookings()->with('vehicle')->latest()->limit(5)->get();
        $pendingBalance = $customer->bookings()->whereNotIn('status', ['cancelled', 'no_show'])->sum('balance_amount');
        $docCount = $customer->documents()->count();
        $verifiedDocs = $customer->documents()->where('status', 'verified')->count();

        return view('customer.dashboard', compact('customer', 'activeBookings', 'recentBookings', 'pendingBalance', 'docCount', 'verifiedDocs'));
    }

    public function bookings()
    {
        $customer = $this->customer();
        $bookings = $customer->bookings()->with(['vehicle', 'pickupBranch', 'returnBranch', 'latestAgreement', 'review'])->latest()->paginate(10);
        return view('customer.bookings', compact('customer', 'bookings'));
    }

    public function showBooking(Booking $booking)
    {
        $customer = $this->customer();
        abort_unless((int) $booking->customer_id === (int) $customer->id, 403);
        $booking->load(['vehicle', 'pickupBranch', 'returnBranch', 'driver', 'addons', 'payments', 'invoices', 'latestAgreement', 'securityDeposit', 'handover', 'vehicleReturn', 'review']);
        return view('customer.booking-show', compact('booking'));
    }

    public function requestExtension(Request $request, Booking $booking)
    {
        $customer = $this->customer();
        abort_unless((int) $booking->customer_id === (int) $customer->id, 403);
        $data = $request->validate([
            'requested_return_at' => ['required', 'date', 'after:' . $booking->return_at->toDateTimeString()],
        ]);
        $booking->update([
            'extension_requested_at' => now(),
            'requested_return_at' => $data['requested_return_at'],
        ]);
        return back()->with('success', 'Extension request submitted. Our team will confirm availability shortly.');
    }

    public function requestCancellation(Request $request, Booking $booking)
    {
        $customer = $this->customer();
        abort_unless((int) $booking->customer_id === (int) $customer->id, 403);
        $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $booking->update([
            'cancellation_requested_at' => now(),
            'cancellation_reason' => $request->reason,
        ]);
        return back()->with('success', 'Cancellation request submitted for manager review.');
    }

    public function submitReview(Request $request, Booking $booking)
    {
        $customer = $this->customer();
        abort_unless((int) $booking->customer_id === (int) $customer->id && $booking->status === 'completed', 403);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        Review::updateOrCreate(
            ['booking_id' => $booking->id, 'customer_id' => $customer->id],
            ['vehicle_id' => $booking->vehicle_id, 'rating' => $data['rating'], 'comment' => $data['comment'], 'is_approved' => true]
        );
        return back()->with('success', 'Thank you for your review!');
    }

    public function invoices()
    {
        $customer = $this->customer();
        $invoices = $customer->invoices()->with('booking.vehicle')->latest()->paginate(15);
        return view('customer.invoices', compact('customer', 'invoices'));
    }

    public function downloadInvoice(Invoice $invoice)
    {
        $customer = $this->customer();
        abort_unless((int) $invoice->customer_id === (int) $customer->id, 403);
        $invoice->load(['items', 'booking.vehicle', 'customer', 'branch', 'payments']);
        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'));
        return $pdf->download($invoice->invoice_number . '.pdf');
    }

    public function downloadAgreement(RentalAgreement $agreement)
    {
        $customer = $this->customer();
        abort_unless((int) $agreement->booking->customer_id === (int) $customer->id, 403);
        $agreement->load(['booking.customer', 'booking.vehicle', 'booking.pickupBranch', 'booking.returnBranch']);
        $pdf = Pdf::loadView('pdf.agreement', compact('agreement'));
        return $pdf->download($agreement->agreement_number . '.pdf');
    }

    public function documents()
    {
        $customer = $this->customer();
        $documents = $customer->documents()->latest()->get();
        return view('customer.documents', compact('customer', 'documents'));
    }

    public function uploadDocument(Request $request)
    {
        $customer = $this->customer();
        $data = $request->validate([
            'type' => ['required', 'in:nic_front,nic_back,passport,driving_licence_front,driving_licence_back,proof_of_address,other'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $file = $data['file'];
        $path = $file->store('customer-documents/' . $customer->id, 'local');

        CustomerDocument::create([
            'customer_id' => $customer->id,
            'type' => $data['type'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'status' => 'pending',
        ]);

        return back()->with('success', 'Document uploaded securely and queued for verification.');
    }

    public function downloadDocument(CustomerDocument $document)
    {
        $customer = $this->customer();
        abort_unless((int) $document->customer_id === (int) $customer->id, 403);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);
        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function support()
    {
        $customer = $this->customer();
        $tickets = $customer->supportTickets()->with('booking')->latest()->paginate(10);
        $bookings = $customer->bookings()->latest()->get();
        return view('customer.support', compact('customer', 'tickets', 'bookings'));
    }

    public function createTicket(Request $request)
    {
        $customer = $this->customer();
        $data = $request->validate([
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'subject' => ['required', 'string', 'max:180'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'message' => ['required', 'string', 'max:2000'],
        ]);
        SupportTicket::create([
            'ticket_number' => NumberGenerator::next('TKT', 'support_tickets', 'ticket_number'),
            'customer_id' => $customer->id,
            'booking_id' => $data['booking_id'] ?? null,
            'contact_name' => $customer->full_name,
            'contact_email' => $customer->email,
            'subject' => $data['subject'],
            'priority' => $data['priority'],
            'message' => $data['message'],
            'status' => 'open',
        ]);
        return back()->with('success', 'Support ticket submitted.');
    }

    public function profile()
    {
        $customer = $this->customer();
        return view('customer.profile', compact('customer'));
    }

    public function updateProfile(Request $request)
    {
        $customer = $this->customer();
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'alternate_phone' => ['nullable', 'string', 'max:40'],
            'driving_licence_no' => ['nullable', 'string', 'max:60'],
            'licence_expiry' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:80'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
        ]);
        $customer->update($data);
        Auth::user()->update(['name' => $data['full_name'], 'phone' => $data['phone']]);
        return back()->with('success', 'Customer profile updated.');
    }
}
