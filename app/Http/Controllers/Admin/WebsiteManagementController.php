<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Models\WebsiteContent;
use App\Models\WebsiteItem;
use App\Services\AuditService;
use App\Services\MediaOptimizationService;
use App\Services\WebsiteContentService;
use Illuminate\Http\Request;

class WebsiteManagementController extends Controller
{
    public const MEDIA_CATEGORIES = [
        'hero' => 'Hero Banners',
        'about' => 'About Us',
        'services' => 'Services',
        'destinations' => 'Travel Destinations',
        'contact' => 'Contact Section',
        'vehicles' => 'Vehicles',
        'branding' => 'Logo & Favicon',
        'general' => 'General',
    ];

    public const VISIBILITY_TOGGLES = [
        'show_featured_vehicles' => 'Featured Vehicles Section',
        'show_categories' => 'Browse by Vehicle Category',
        'show_about' => 'About Car365 Split Section',
        'show_stats' => 'Company Live Statistics Strip',
        'show_services' => 'Rental Services Section',
        'show_why_choose' => 'Why Choose Car365 Section',
        'show_how_it_works' => 'How It Works (4-Step Process)',
        'show_destinations' => 'Explore Sri Lanka Destinations',
        'show_reviews' => 'Verified Customer Reviews',
        'show_contact' => 'Homepage Contact & Inquiry Split Section',
    ];

    public function __construct(protected MediaOptimizationService $mediaService) {}

    protected function contentValues(string|array $sections): array
    {
        $sections = is_array($sections) ? $sections : [$sections];
        $rows = WebsiteContent::with(['media', 'draftMedia'])->whereIn('section', $sections)->get()->keyBy('key');
        $out = [];
        foreach ($rows as $key => $row) {
            $out[$key] = [
                'value' => $row->has_unpublished_changes && $row->draft_value !== null ? $row->draft_value : $row->value,
                'published_value' => $row->value,
                'media_id' => $row->has_unpublished_changes && $row->draft_media_asset_id ? $row->draft_media_asset_id : $row->media_asset_id,
                'media' => ($row->has_unpublished_changes && $row->draftMedia) ? $row->draftMedia : $row->media,
                'has_draft' => (bool) $row->has_unpublished_changes,
            ];
        }
        return $out;
    }

    protected function libraryAssets()
    {
        return MediaAsset::orderBy('sort_order')->orderByDesc('id')->get();
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Homepage & Hero Banners
    |--------------------------------------------------------------------------
    */
    public function homepage()
    {
        $contents = $this->contentValues('hero');
        $banners = WebsiteItem::with(['media', 'mobileMedia'])
            ->where('type', 'hero_banner')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $library = $this->libraryAssets();
        $hasDrafts = WebsiteContentService::hasPendingDrafts();

        return view('admin.website.homepage', compact('contents', 'banners', 'library', 'hasDrafts'));
    }

    public function saveHomepage(Request $request)
    {
        $data = $request->validate([
            'action' => ['nullable', 'in:draft,publish'],
            'hero_eyebrow' => ['nullable', 'string', 'max:120'],
            'hero_heading' => ['required', 'string', 'max:160'],
            'hero_description' => ['required', 'string', 'max:800'],
            'hero_primary_cta_text' => ['required', 'string', 'max:60'],
            'hero_primary_cta_url' => ['required', 'string', 'max:200'],
            'hero_secondary_cta_text' => ['required', 'string', 'max:60'],
            'hero_secondary_cta_url' => ['required', 'string', 'max:200'],
            'hero_badge_title' => ['nullable', 'string', 'max:100'],
            'hero_badge_subtitle' => ['nullable', 'string', 'max:140'],
            'hero_desktop_media_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'hero_mobile_media_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'hero_desktop_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'hero_mobile_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'hero_desktop_alt' => ['nullable', 'string', 'max:255'],
            'hero_mobile_alt' => ['nullable', 'string', 'max:255'],
        ]);

        $publish = ($data['action'] ?? 'publish') === 'publish';

        $textKeys = [
            'hero_eyebrow', 'hero_heading', 'hero_description',
            'hero_primary_cta_text', 'hero_primary_cta_url',
            'hero_secondary_cta_text', 'hero_secondary_cta_url',
            'hero_badge_title', 'hero_badge_subtitle',
        ];
        foreach ($textKeys as $k) {
            WebsiteContentService::saveContent('hero', $k, $data[$k] ?? '', null, $publish);
        }

        // Desktop hero image
        $desktopId = $data['hero_desktop_media_id'] ?? null;
        if ($request->hasFile('hero_desktop_upload')) {
            try {
                $asset = $this->mediaService->uploadAndOptimize(
                    $request->file('hero_desktop_upload'),
                    'hero',
                    'Homepage Desktop Hero',
                    $data['hero_desktop_alt'] ?? null,
                    50, 50, 1800
                );
                $desktopId = $asset->id;
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['hero_desktop_upload' => $e->getMessage()])->withInput();
            }
        }
        if ($desktopId) {
            WebsiteContentService::saveContent('hero', 'hero_desktop_image', null, (int) $desktopId, $publish);
        }

        // Mobile hero image
        $mobileId = $data['hero_mobile_media_id'] ?? null;
        if ($request->hasFile('hero_mobile_upload')) {
            try {
                $asset = $this->mediaService->uploadAndOptimize(
                    $request->file('hero_mobile_upload'),
                    'hero',
                    'Homepage Mobile Hero',
                    $data['hero_mobile_alt'] ?? null,
                    50, 50, 1080
                );
                $mobileId = $asset->id;
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['hero_mobile_upload' => $e->getMessage()])->withInput();
            }
        }
        if ($mobileId) {
            WebsiteContentService::saveContent('hero', 'hero_mobile_image', null, (int) $mobileId, $publish);
        }

        AuditService::log($publish ? 'publish' : 'draft', 'website_cms', ($publish ? 'Published' : 'Saved draft for') . ' Homepage & Hero section');

        return back()->with('success', $publish
            ? 'Homepage & Hero changes published live and cache cleared.'
            : 'Draft saved safely. Click "Preview Website" to inspect before publishing.');
    }

    /*
    |--------------------------------------------------------------------------
    | 2. About Us
    |--------------------------------------------------------------------------
    */
    public function about()
    {
        $contents = $this->contentValues('about');
        $library = $this->libraryAssets();
        $hasDrafts = WebsiteContentService::hasPendingDrafts();
        return view('admin.website.about', compact('contents', 'library', 'hasDrafts'));
    }

    public function saveAbout(Request $request)
    {
        $data = $request->validate([
            'action' => ['nullable', 'in:draft,publish'],
            'about_heading' => ['required', 'string', 'max:180'],
            'about_intro' => ['required', 'string', 'max:1500'],
            'about_secondary_text' => ['nullable', 'string', 'max:1500'],
            'about_cta_text' => ['required', 'string', 'max:60'],
            'about_media_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'about_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'about_alt' => ['nullable', 'string', 'max:255'],
        ]);

        $publish = ($data['action'] ?? 'publish') === 'publish';

        foreach (['about_heading', 'about_intro', 'about_secondary_text', 'about_cta_text'] as $k) {
            WebsiteContentService::saveContent('about', $k, $data[$k] ?? '', null, $publish);
        }

        $mediaId = $data['about_media_id'] ?? null;
        if ($request->hasFile('about_upload')) {
            try {
                $asset = $this->mediaService->uploadAndOptimize(
                    $request->file('about_upload'),
                    'about',
                    'About Car365 Photo',
                    $data['about_alt'] ?? null
                );
                $mediaId = $asset->id;
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['about_upload' => $e->getMessage()])->withInput();
            }
        }
        if ($mediaId) {
            WebsiteContentService::saveContent('about', 'about_image', null, (int) $mediaId, $publish);
        }

        AuditService::log($publish ? 'publish' : 'draft', 'website_cms', ($publish ? 'Published' : 'Saved draft for') . ' About Us section');

        return back()->with('success', $publish
            ? 'About Us content published live.'
            : 'About Us draft saved. Use Preview Website to verify before publishing.');
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Services & 5. Travel Destinations & Hero Banners (Reusable WebsiteItem CRUD)
    |--------------------------------------------------------------------------
    */
    public function services()
    {
        $items = WebsiteItem::with('media')
            ->where('type', 'service')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $library = $this->libraryAssets();
        $hasDrafts = WebsiteContentService::hasPendingDrafts();
        return view('admin.website.services', compact('items', 'library', 'hasDrafts'));
    }

    public function destinations()
    {
        $items = WebsiteItem::with('media')
            ->where('type', 'destination')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $library = $this->libraryAssets();
        $hasDrafts = WebsiteContentService::hasPendingDrafts();
        return view('admin.website.destinations', compact('items', 'library', 'hasDrafts'));
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:hero_banner,service,destination'],
            'title' => ['required', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'tag' => ['nullable', 'string', 'max:80'],
            'cta_text' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'secondary_cta_text' => ['nullable', 'string', 'max:80'],
            'secondary_cta_url' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'media_asset_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'mobile_media_asset_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'photo_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'mobile_photo_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'photo_alt' => ['nullable', 'string', 'max:255'],
        ]);

        $category = match ($data['type']) {
            'hero_banner' => 'hero',
            'service' => 'services',
            'destination' => 'destinations',
        };

        $mediaId = $data['media_asset_id'] ?? null;
        if ($request->hasFile('photo_upload')) {
            try {
                $asset = $this->mediaService->uploadAndOptimize(
                    $request->file('photo_upload'),
                    $category,
                    $data['title'],
                    ($data['photo_alt'] ?? null) ?: $data['title']
                );
                $mediaId = $asset->id;
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['photo_upload' => $e->getMessage()])->withInput();
            }
        }

        $mobileMediaId = $data['mobile_media_asset_id'] ?? null;
        if ($request->hasFile('mobile_photo_upload')) {
            try {
                $mAsset = $this->mediaService->uploadAndOptimize(
                    $request->file('mobile_photo_upload'),
                    $category,
                    $data['title'] . ' (Mobile)',
                    ($data['photo_alt'] ?? null) ?: $data['title'],
                    50, 50, 1080
                );
                $mobileMediaId = $mAsset->id;
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['mobile_photo_upload' => $e->getMessage()])->withInput();
            }
        }

        $item = WebsiteItem::create([
            'type' => $data['type'],
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'description' => $data['description'] ?? null,
            'tag' => $data['tag'] ?? null,
            'cta_text' => $data['cta_text'] ?? null,
            'cta_url' => $data['cta_url'] ?? null,
            'secondary_cta_text' => $data['secondary_cta_text'] ?? null,
            'secondary_cta_url' => $data['secondary_cta_url'] ?? null,
            'media_asset_id' => $mediaId ?: null,
            'mobile_media_asset_id' => $mobileMediaId ?: null,
            'sort_order' => $data['sort_order'] ?? ((int) WebsiteItem::where('type', $data['type'])->max('sort_order') + 1),
            'is_active' => $request->has('is_active') ? (bool) $data['is_active'] : true,
        ]);

        WebsiteContentService::clearCache();
        AuditService::log('create', 'website_cms', "Added website {$item->type}: {$item->title}", $item);

        return back()->with('success', ucfirst(str_replace('_', ' ', $item->type)) . ' added and published.');
    }

    public function updateItem(Request $request, WebsiteItem $item)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'tag' => ['nullable', 'string', 'max:80'],
            'cta_text' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'secondary_cta_text' => ['nullable', 'string', 'max:80'],
            'secondary_cta_url' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'media_asset_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'mobile_media_asset_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'photo_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'mobile_photo_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'photo_alt' => ['nullable', 'string', 'max:255'],
        ]);

        $category = match ($item->type) {
            'hero_banner' => 'hero',
            'service' => 'services',
            'destination' => 'destinations',
            default => 'general',
        };

        $mediaId = array_key_exists('media_asset_id', $data) ? ($data['media_asset_id'] ?: $item->media_asset_id) : $item->media_asset_id;
        if ($request->hasFile('photo_upload')) {
            try {
                $asset = $this->mediaService->uploadAndOptimize(
                    $request->file('photo_upload'),
                    $category,
                    $data['title'],
                    ($data['photo_alt'] ?? null) ?: $data['title']
                );
                $mediaId = $asset->id;
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['photo_upload' => $e->getMessage()]);
            }
        }

        $mobileMediaId = array_key_exists('mobile_media_asset_id', $data) ? ($data['mobile_media_asset_id'] ?: $item->mobile_media_asset_id) : $item->mobile_media_asset_id;
        if ($request->hasFile('mobile_photo_upload')) {
            try {
                $mAsset = $this->mediaService->uploadAndOptimize(
                    $request->file('mobile_photo_upload'),
                    $category,
                    $data['title'] . ' (Mobile)',
                    ($data['photo_alt'] ?? null) ?: $data['title'],
                    50, 50, 1080
                );
                $mobileMediaId = $mAsset->id;
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['mobile_photo_upload' => $e->getMessage()]);
            }
        }

        $item->update([
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'description' => $data['description'] ?? null,
            'tag' => $data['tag'] ?? null,
            'cta_text' => $data['cta_text'] ?? null,
            'cta_url' => $data['cta_url'] ?? null,
            'secondary_cta_text' => $data['secondary_cta_text'] ?? $item->secondary_cta_text,
            'secondary_cta_url' => $data['secondary_cta_url'] ?? $item->secondary_cta_url,
            'media_asset_id' => $mediaId,
            'mobile_media_asset_id' => $mobileMediaId,
            'sort_order' => $data['sort_order'] ?? $item->sort_order,
            'is_active' => $request->boolean('is_active'),
        ]);

        WebsiteContentService::clearCache();
        AuditService::log('update', 'website_cms', "Updated website {$item->type}: {$item->title}", $item);

        return back()->with('success', "Updated \"{$item->title}\" and refreshed website cache.");
    }

    public function destroyItem(WebsiteItem $item)
    {
        $title = $item->title;
        $type = $item->type;
        $item->delete();
        WebsiteContentService::clearCache();
        AuditService::log('delete', 'website_cms', "Removed website {$type}: {$title}");

        return back()->with('success', "Removed \"{$title}\".");
    }

    /*
    |--------------------------------------------------------------------------
    | 4. Featured Vehicles (Reuses existing Fleet Vehicles table)
    |--------------------------------------------------------------------------
    */
    public function featuredVehicles()
    {
        $vehicles = Vehicle::with(['category', 'branch'])
            ->rentable()
            ->orderByDesc('is_featured')
            ->orderBy('daily_rate')
            ->get();
        $library = $this->libraryAssets();
        $hasDrafts = WebsiteContentService::hasPendingDrafts();
        return view('admin.website.featured-vehicles', compact('vehicles', 'library', 'hasDrafts'));
    }

    public function updateFeaturedVehicle(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate([
            'is_featured' => ['nullable', 'boolean'],
            'media_asset_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'photo_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $updates = ['is_featured' => $request->boolean('is_featured')];

        if ($request->hasFile('photo_upload')) {
            try {
                $asset = $this->mediaService->uploadAndOptimize(
                    $request->file('photo_upload'),
                    'vehicles',
                    $vehicle->name,
                    "{$vehicle->name} ({$vehicle->year}) rental vehicle"
                );
                $updates['primary_image'] = $asset->file_path;
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['photo_upload' => $e->getMessage()]);
            }
        } elseif (!empty($data['media_asset_id'])) {
            $asset = MediaAsset::find($data['media_asset_id']);
            if ($asset) {
                $updates['primary_image'] = $asset->file_path;
            }
        }

        $vehicle->update($updates);
        WebsiteContentService::clearCache();
        AuditService::log('update', 'website_cms', "Updated featured display for vehicle {$vehicle->name}", $vehicle);

        return back()->with('success', "Updated website display for {$vehicle->name}.");
    }

    /*
    |--------------------------------------------------------------------------
    | 6. Customer Reviews (Reuses existing Reviews table)
    |--------------------------------------------------------------------------
    */
    public function reviews()
    {
        $reviews = Review::with(['customer', 'vehicle', 'booking'])->latest()->paginate(20);
        $showReviews = WebsiteContentService::bool('show_reviews', true);
        $hasDrafts = WebsiteContentService::hasPendingDrafts();
        return view('admin.website.reviews', compact('reviews', 'showReviews', 'hasDrafts'));
    }

    public function updateReview(Request $request, Review $review)
    {
        $review->update([
            'is_approved' => $request->boolean('is_approved'),
            'is_featured' => $request->boolean('is_featured'),
        ]);
        WebsiteContentService::clearCache();
        AuditService::log('update', 'website_cms', "Updated review #{$review->id} visibility", $review);

        return back()->with('success', 'Customer review visibility updated.');
    }

    public function destroyReview(Review $review)
    {
        $id = $review->id;
        $review->delete();
        WebsiteContentService::clearCache();
        AuditService::log('delete', 'website_cms', "Deleted customer review #{$id}");
        return back()->with('success', 'Customer review deleted.');
    }

    /*
    |--------------------------------------------------------------------------
    | 7. Contact Section & Social Links
    |--------------------------------------------------------------------------
    */
    public function contact()
    {
        $contents = $this->contentValues(['contact', 'social']);
        $library = $this->libraryAssets();
        $hasDrafts = WebsiteContentService::hasPendingDrafts();
        return view('admin.website.contact', compact('contents', 'library', 'hasDrafts'));
    }

    public function saveContact(Request $request)
    {
        $data = $request->validate([
            'action' => ['nullable', 'in:draft,publish'],
            'contact_heading' => ['required', 'string', 'max:160'],
            'contact_subtitle' => ['required', 'string', 'max:600'],
            'company_address' => ['required', 'string', 'max:255'],
            'company_phone' => ['required', 'string', 'max:60'],
            'company_email' => ['required', 'email', 'max:150'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_linkedin' => ['nullable', 'url', 'max:255'],
            'social_youtube' => ['nullable', 'url', 'max:255'],
            'contact_media_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'contact_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'contact_alt' => ['nullable', 'string', 'max:255'],
        ]);

        $publish = ($data['action'] ?? 'publish') === 'publish';

        foreach (['contact_heading', 'contact_subtitle'] as $k) {
            WebsiteContentService::saveContent('contact', $k, $data[$k] ?? '', null, $publish);
        }
        foreach (['social_facebook', 'social_instagram', 'social_linkedin', 'social_youtube'] as $k) {
            WebsiteContentService::saveContent('social', $k, $data[$k] ?? '', null, $publish);
        }

        $mediaId = $data['contact_media_id'] ?? null;
        if ($request->hasFile('contact_upload')) {
            try {
                $asset = $this->mediaService->uploadAndOptimize(
                    $request->file('contact_upload'),
                    'contact',
                    'Contact Section Photo',
                    $data['contact_alt'] ?? null
                );
                $mediaId = $asset->id;
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['contact_upload' => $e->getMessage()])->withInput();
            }
        }
        if ($mediaId) {
            WebsiteContentService::saveContent('contact', 'contact_image', null, (int) $mediaId, $publish);
        }

        if ($publish) {
            Setting::setValue('company_address', $data['company_address'], 'company');
            Setting::setValue('company_phone', $data['company_phone'], 'company');
            Setting::setValue('company_email', $data['company_email'], 'company');
            WebsiteContentService::clearCache();
        }

        AuditService::log($publish ? 'publish' : 'draft', 'website_cms', ($publish ? 'Published' : 'Saved draft for') . ' Contact section & social links');

        return back()->with('success', $publish
            ? 'Contact details, photograph, and social links published live.'
            : 'Contact section draft saved. Preview before publishing.');
    }

    /*
    |--------------------------------------------------------------------------
    | 8. Media Library
    |--------------------------------------------------------------------------
    */
    public function media(Request $request)
    {
        $query = MediaAsset::query();
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }
        if ($request->filled('q')) {
            $term = '%' . $request->string('q') . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('alt_text', 'like', $term));
        }

        $assets = $query->orderBy('sort_order')->orderByDesc('id')->paginate(24)->withQueryString();
        $usageMap = [];
        foreach ($assets as $a) {
            $usageMap[$a->id] = $this->mediaService->usageReferences($a);
        }

        $categories = self::MEDIA_CATEGORIES;
        $hasDrafts = WebsiteContentService::hasPendingDrafts();
        return view('admin.website.media', compact('assets', 'usageMap', 'categories', 'hasDrafts'));
    }

    public function uploadMedia(Request $request)
    {
        $request->validate([
            'category' => ['required', 'string', 'in:' . implode(',', array_keys(self::MEDIA_CATEGORIES))],
            'files' => ['required', 'array', 'min:1', 'max:12'],
            'files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $uploaded = 0;
        $errors = [];
        foreach ($request->file('files', []) as $idx => $file) {
            try {
                $this->mediaService->uploadAndOptimize(
                    $file,
                    $request->input('category', 'general'),
                    null,
                    $request->input('alt_text') ?: null
                );
                $uploaded++;
            } catch (\InvalidArgumentException $e) {
                $errors[] = $file->getClientOriginalName() . ': ' . $e->getMessage();
            }
        }

        if ($uploaded === 0 && count($errors)) {
            return back()->withErrors(['files' => implode(' ', $errors)]);
        }

        WebsiteContentService::clearCache();
        AuditService::log('upload', 'website_cms', "Uploaded and optimized {$uploaded} photograph(s) to Media Library");

        $msg = "{$uploaded} photograph(s) uploaded, compressed to WebP, and thumbnailed.";
        if (count($errors)) {
            $msg .= ' Skipped invalid files: ' . implode('; ', $errors);
        }
        return back()->with('success', $msg);
    }

    public function updateMedia(Request $request, MediaAsset $asset)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:' . implode(',', array_keys(self::MEDIA_CATEGORIES))],
            'focal_x' => ['required', 'integer', 'min:0', 'max:100'],
            'focal_y' => ['required', 'integer', 'min:0', 'max:100'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'replace_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $asset->update([
            'title' => $data['title'],
            'alt_text' => $data['alt_text'] ?? '',
            'category' => $data['category'],
            'focal_x' => $data['focal_x'],
            'focal_y' => $data['focal_y'],
            'sort_order' => $data['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($request->hasFile('replace_file')) {
            try {
                $this->mediaService->replaceAssetFile($asset, $request->file('replace_file'));
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['replace_file' => $e->getMessage()]);
            }
        }

        WebsiteContentService::clearCache();
        AuditService::log('update', 'website_cms', "Updated media asset #{$asset->id} ({$asset->title})", $asset);

        return back()->with('success', "Saved changes to \"{$asset->title}\".");
    }

    public function destroyMedia(MediaAsset $asset)
    {
        $result = $this->mediaService->deleteIfUnused($asset);
        if (!$result['deleted']) {
            return back()->with('error', $result['message']);
        }

        WebsiteContentService::clearCache();
        AuditService::log('delete', 'website_cms', "Deleted unused media asset: {$asset->title}");

        return back()->with('success', $result['message']);
    }

    /*
    |--------------------------------------------------------------------------
    | 9. Website Settings (Logo, Favicon, Section Visibility, SEO, Publish & Cache)
    |--------------------------------------------------------------------------
    */
    public function settings()
    {
        $toggles = self::VISIBILITY_TOGGLES;
        $values = [];
        foreach (array_keys($toggles) as $k) {
            $values[$k] = WebsiteContentService::bool($k, true);
        }
        $seoDescription = WebsiteContentService::text('seo_meta_description', '');
        $hasDrafts = WebsiteContentService::hasPendingDrafts();
        return view('admin.website.settings', compact('toggles', 'values', 'seoDescription', 'hasDrafts'));
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'seo_meta_description' => ['nullable', 'string', 'max:320'],
            'logo_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'favicon_upload' => ['nullable', 'file', 'mimes:png,webp,jpg,jpeg,ico', 'max:1024'],
            'reset_logo' => ['nullable', 'boolean'],
            'reset_favicon' => ['nullable', 'boolean'],
        ]);

        Setting::setValue('company_name', $data['company_name'], 'company');
        WebsiteContentService::saveContent('settings', 'seo_meta_description', $data['seo_meta_description'] ?? '', null, true);

        foreach (array_keys(self::VISIBILITY_TOGGLES) as $k) {
            WebsiteContentService::saveContent('visibility', $k, $request->boolean($k) ? '1' : '0', null, true);
        }

        if ($request->boolean('reset_logo')) {
            Setting::setValue('company_logo', '', 'company');
        } elseif ($request->hasFile('logo_upload')) {
            try {
                $asset = $this->mediaService->uploadAndOptimize(
                    $request->file('logo_upload'),
                    'branding',
                    'Website Logo',
                    $data['company_name'] . ' Logo',
                    50, 50, 800
                );
                Setting::setValue('company_logo', $asset->file_path, 'company');
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['logo_upload' => $e->getMessage()]);
            }
        }

        if ($request->boolean('reset_favicon')) {
            Setting::setValue('company_favicon', '', 'company');
        } elseif ($request->hasFile('favicon_upload')) {
            $ext = strtolower($request->file('favicon_upload')->getClientOriginalExtension());
            if ($ext === 'ico') {
                $path = $request->file('favicon_upload')->store('website-media/branding', 'public');
                Setting::setValue('company_favicon', $path, 'company');
            } else {
                try {
                    $asset = $this->mediaService->uploadAndOptimize(
                        $request->file('favicon_upload'),
                        'branding',
                        'Website Favicon',
                        $data['company_name'] . ' Favicon',
                        50, 50, 256
                    );
                    Setting::setValue('company_favicon', $asset->file_path, 'company');
                } catch (\InvalidArgumentException $e) {
                    return back()->withErrors(['favicon_upload' => $e->getMessage()]);
                }
            }
        }

        WebsiteContentService::clearCache();
        AuditService::log('update', 'website_cms', 'Updated website branding, section visibility, and SEO settings');

        return back()->with('success', 'Website settings saved and live cache refreshed.');
    }

    public function publishAll()
    {
        $count = WebsiteContentService::publishAllDrafts();
        AuditService::log('publish', 'website_cms', "Published {$count} pending website draft(s) live");
        return back()->with('success', $count > 0
            ? "Published {$count} pending draft change(s) to the live website."
            : 'All website content is already published and up to date.');
    }

    public function clearCache()
    {
        WebsiteContentService::clearCache();
        return back()->with('success', 'Website content and media caches cleared.');
    }
}
