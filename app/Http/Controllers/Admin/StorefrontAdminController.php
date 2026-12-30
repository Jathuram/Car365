<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Driver;
use App\Models\PartnerInquiry;
use App\Models\PermitApplication;
use App\Models\PromoCode;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StorefrontAdminController extends Controller
{
    // --- Permits ---
    public function permits()
    {
        $permits = PermitApplication::latest()->paginate(20);
        return view('admin.storefront.permits', compact('permits'));
    }

    public function updatePermit(Request $request, PermitApplication $permit)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,verified,issued,delivered,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $permit->update($data);
        AuditService::log('update', 'permits', "Updated permit {$permit->reference_number} to {$data['status']}", $permit);
        return back()->with('success', "Permit {$permit->reference_number} updated.");
    }

    public function downloadPermitFile(PermitApplication $permit, string $type)
    {
        $path = $type === 'passport' ? $permit->passport_file_path : $permit->licence_file_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path);
    }

    // --- Transfers ---
    public function transfers()
    {
        $bookings = TransferBooking::with(['route', 'driver'])->latest()->paginate(20);
        $routes = TransferRoute::orderBy('origin')->orderBy('destination')->get();
        $drivers = Driver::where('status', 'available')->orderBy('full_name')->get();
        return view('admin.storefront.transfers', compact('bookings', 'routes', 'drivers'));
    }

    public function updateTransferBooking(Request $request, TransferBooking $transfer)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,confirmed,assigned,completed,cancelled'],
            'driver_id' => ['nullable', 'exists:drivers,id'],
            'quoted_price' => ['required', 'numeric', 'min:0'],
        ]);
        $transfer->update($data);
        AuditService::log('update', 'transfers', "Updated transfer {$transfer->reference_number} to {$data['status']}", $transfer);
        return back()->with('success', "Transfer {$transfer->reference_number} updated.");
    }

    public function storeTransferRoute(Request $request)
    {
        $data = $request->validate([
            'origin' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'distance_km' => ['required', 'integer', 'min:1'],
            'estimated_duration' => ['required', 'string', 'max:60'],
            'sedan_price' => ['required', 'numeric', 'min:0'],
            'suv_price' => ['required', 'numeric', 'min:0'],
            'van_price' => ['required', 'numeric', 'min:0'],
            'luxury_price' => ['required', 'numeric', 'min:0'],
        ]);
        TransferRoute::create($data + ['is_active' => true]);
        return back()->with('success', 'Transfer route added.');
    }

    public function destroyTransferRoute(TransferRoute $route)
    {
        $route->delete();
        return back()->with('success', 'Transfer route removed.');
    }

    // --- Promo Codes ---
    public function promos()
    {
        $promos = PromoCode::latest()->get();
        return view('admin.storefront.promos', compact('promos'));
    }

    public function storePromo(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:promo_codes,code'],
            'description' => ['nullable', 'string', 'max:200'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'min:1'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
        ]);
        $data['code'] = strtoupper(trim($data['code']));
        $data['min_order_amount'] = $data['min_order_amount'] ?? 0;
        PromoCode::create($data + ['is_active' => true]);
        return back()->with('success', "Promo code {$data['code']} created.");
    }

    public function togglePromo(PromoCode $promo)
    {
        $promo->update(['is_active' => !$promo->is_active]);
        return back()->with('success', "Promo code {$promo->code} updated.");
    }

    public function destroyPromo(PromoCode $promo)
    {
        $promo->delete();
        return back()->with('success', 'Promo code deleted.');
    }

    // --- Blogs ---
    public function blogs()
    {
        $posts = BlogPost::latest()->paginate(20);
        return view('admin.storefront.blogs', compact('posts'));
    }

    public function storeBlog(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:60'],
            'excerpt' => ['required', 'string', 'max:400'],
            'content' => ['required', 'string'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'read_time_minutes' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);
        $slug = Str::slug($data['title']) . '-' . substr(uniqid(), -4);
        BlogPost::create([
            'title' => $data['title'],
            'slug' => $slug,
            'category' => $data['category'],
            'excerpt' => $data['excerpt'],
            'content' => $data['content'],
            'author_name' => $data['author_name'] ?: 'Car365 Editorial',
            'read_time_minutes' => $data['read_time_minutes'] ?: 5,
            'is_published' => true,
            'published_at' => now(),
        ]);
        return back()->with('success', 'Blog post published.');
    }

    public function destroyBlog(BlogPost $post)
    {
        $post->delete();
        return back()->with('success', 'Blog post deleted.');
    }

    // --- Partners ---
    public function partners()
    {
        $inquiries = PartnerInquiry::latest()->paginate(20);
        return view('admin.storefront.partners', compact('inquiries'));
    }

    public function updatePartner(Request $request, PartnerInquiry $partner)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,reviewing,approved,rejected'],
        ]);
        $partner->update($data);
        return back()->with('success', "Partner inquiry {$partner->reference_number} updated.");
    }
}
