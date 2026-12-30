<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupportController extends Controller
{
    public function index()
    {
        $tickets = SupportTicket::with(['customer', 'booking'])->latest()->paginate(15);
        $reviews = Review::with(['customer', 'vehicle', 'booking'])->latest()->paginate(15, ['*'], 'reviews_page');
        return view('admin.support.index', compact('tickets', 'reviews'));
    }

    public function replyTicket(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'admin_reply' => ['required', 'string', 'max:2000'],
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
        ]);
        $ticket->update([
            'admin_reply' => $data['admin_reply'],
            'status' => $data['status'],
            'assigned_to' => Auth::id(),
            'replied_at' => now(),
        ]);
        return back()->with('success', "Ticket {$ticket->ticket_number} updated.");
    }

    public function toggleReview(Review $review)
    {
        $review->update(['is_approved' => !$review->is_approved]);
        return back()->with('success', 'Review visibility updated.');
    }
}
