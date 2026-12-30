@extends('layouts.admin')

@section('title', 'Media Library')
@section('header', 'Media Library')
@section('breadcrumb', 'Website Management / Media Library')

@section('content')
@include('admin.website.partials.cms-toolbar', [
    'title' => 'Media Library & Image Optimizer',
    'subtitle' => 'Upload multiple photographs with live preview, auto-WebP compression, thumbnails, alt text, focal-point cropping, and safe in-use protection.',
    'hasDrafts' => $hasDrafts,
])

<!-- Multi-File Upload Panel with Client-Side Previews -->
<form method="POST" action="{{ route('admin.website.media.upload') }}" enctype="multipart/form-data"
      x-data="{
          previews: [],
          handleFiles(e) {
              this.previews = [];
              Array.from(e.target.files).forEach(file => {
                  const reader = new FileReader();
                  reader.onload = ev => this.previews.push({ name: file.name, size: (file.size/1024).toFixed(0) + ' KB', src: ev.target.result });
                  reader.readAsDataURL(file);
              });
          }
      }"
      class="mb-6 card p-5">
    @csrf
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E5E7EB] pb-3 mb-4">
        <div>
            <h2 class="text-[15px] font-semibold text-[#181D23]">Upload Photographs</h2>
            <p class="text-[12px] text-[#667085]">Accepts genuine JPG, JPEG, PNG, or WebP (max 8 MB each). Automatically compressed to WebP + 480px thumbnail.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
        <div class="md:col-span-3">
            <label class="label">Category *</label>
            <select name="category" required class="input h-10">
                @foreach($categories as $cKey => $cLabel)
                    <option value="{{ $cKey }}">{{ $cLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-4">
            <label class="label">Select Photographs (Single or Multiple) *</label>
            <input type="file" name="files[]" multiple required accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" @change="handleFiles($event)" class="input h-10 pt-2 text-[12px]">
        </div>
        <div class="md:col-span-3">
            <label class="label">Default Alt Text (optional)</label>
            <input type="text" name="alt_text" placeholder="Descriptive photo alt text" class="input h-10">
        </div>
        <div class="md:col-span-2">
            <button type="submit" class="btn-primary h-10 w-full justify-center">Upload &amp; Optimize</button>
        </div>
    </div>

    <template x-if="previews.length > 0">
        <div class="mt-4 border-t border-[#E5E7EB] pt-4">
            <p class="text-[12px] font-semibold text-[#343D48] mb-2.5">Preview Before Saving (<span x-text="previews.length"></span> selected)</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
                <template x-for="(p, i) in previews" :key="i">
                    <div class="overflow-hidden rounded-[8px] border border-[#E5E7EB] bg-[#F9FAFB]">
                        <img :src="p.src" class="h-24 w-full object-cover" alt="Upload preview">
                        <div class="p-1.5">
                            <p class="text-[11px] font-medium text-[#181D23] truncate" x-text="p.name"></p>
                            <p class="text-[10px] text-[#667085]" x-text="p.size"></p>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
</form>

<!-- Filter Bar -->
<form method="GET" action="{{ route('admin.website.media') }}" class="mb-5 flex flex-wrap items-center gap-3">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by title or alt text..." class="input h-9 w-64">
    <select name="category" class="input h-9 w-48">
        <option value="">All Categories</option>
        @foreach($categories as $cKey => $cLabel)
            <option value="{{ $cKey }}" {{ request('category') === $cKey ? 'selected' : '' }}>{{ $cLabel }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn-secondary h-9">Filter</button>
    @if(request()->anyFilled(['q', 'category']))
        <a href="{{ route('admin.website.media') }}" class="text-[12.5px] font-medium text-[#475467] hover:text-[#181D23]">Reset</a>
    @endif
</form>

<!-- Media Grid with Interactive Focal Point Picker -->
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
    @forelse($assets as $asset)
        @php $refs = $usageMap[$asset->id] ?? []; @endphp
        <div class="card overflow-hidden flex flex-col"
             x-data="{
                 fx: {{ (int) $asset->focal_x }},
                 fy: {{ (int) $asset->focal_y }},
                 setFocal(e) {
                     const rect = e.currentTarget.getBoundingClientRect();
                     this.fx = Math.max(0, Math.min(100, Math.round(((e.clientX - rect.left) / rect.width) * 100)));
                     this.fy = Math.max(0, Math.min(100, Math.round(((e.clientY - rect.top) / rect.height) * 100)));
                 }
             }">
            <!-- Clickable Focal Point Image Preview -->
            <div class="relative h-44 w-full bg-[#F1F3F5] cursor-crosshair select-none overflow-hidden" @click="setFocal($event)" title="Click anywhere on the photograph to set focal / crop position">
                <img src="{{ $asset->thumbnail_url }}" :style="`object-position: ${fx}% ${fy}%`" alt="{{ $asset->alt_text }}" loading="lazy" class="h-full w-full object-cover">
                <span class="pointer-events-none absolute h-4 w-4 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-[#181D23]/80 shadow" :style="`left: ${fx}%; top: ${fy}%`"></span>
                <div class="absolute top-2 left-2 flex items-center gap-1.5">
                    <span class="rounded bg-[#181D23]/85 px-2 py-0.5 text-[10.5px] font-medium uppercase text-white">{{ $asset->category }}</span>
                    @if(!$asset->is_active)
                        <span class="rounded bg-[#DC2626] px-2 py-0.5 text-[10.5px] font-medium text-white">Disabled</span>
                    @endif
                </div>
                <span class="absolute bottom-2 right-2 rounded bg-white/90 px-2 py-0.5 text-[10.5px] font-medium text-[#181D23]">
                    {{ $asset->width }}×{{ $asset->height }} • {{ $asset->formatted_size }}
                </span>
            </div>

            <form method="POST" action="{{ route('admin.website.media.update', $asset) }}" enctype="multipart/form-data" class="flex flex-1 flex-col p-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="text-[11px] font-medium text-[#667085]">Title</label>
                    <input type="text" name="title" value="{{ $asset->title }}" required class="input h-8 text-[12.5px]">
                </div>
                <div>
                    <label class="text-[11px] font-medium text-[#667085]">Alt Text</label>
                    <input type="text" name="alt_text" value="{{ $asset->alt_text }}" class="input h-8 text-[12.5px]">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="text-[11px] font-medium text-[#667085]">Category</label>
                        <select name="category" class="input h-8 text-[12px]">
                            @foreach($categories as $cKey => $cLabel)
                                <option value="{{ $cKey }}" {{ $asset->category === $cKey ? 'selected' : '' }}>{{ $cLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[11px] font-medium text-[#667085]">Focal X/Y %</label>
                        <div class="flex items-center gap-1">
                            <input type="number" name="focal_x" x-model="fx" min="0" max="100" class="input h-8 px-1.5 text-[12px] text-center">
                            <input type="number" name="focal_y" x-model="fy" min="0" max="100" class="input h-8 px-1.5 text-[12px] text-center">
                        </div>
                    </div>
                    <div>
                        <label class="text-[11px] font-medium text-[#667085]">Order</label>
                        <input type="number" name="sort_order" value="{{ $asset->sort_order }}" min="0" class="input h-8 text-[12px]">
                    </div>
                </div>

                <div>
                    <label class="text-[11px] font-medium text-[#667085]">Replace Photograph File (keeps all links)</label>
                    <input type="file" name="replace_file" accept=".jpg,.jpeg,.png,.webp" class="input h-8 pt-1 text-[11.5px]">
                </div>

                <!-- Usage Protection Status -->
                <div class="rounded-[6px] border border-[#E5E7EB] bg-[#F9FAFB] px-2.5 py-2 text-[11.5px]">
                    @if(count($refs) > 0)
                        <p class="font-semibold text-[#181D23]">In Use ({{ count($refs) }}) — Protected from deletion</p>
                        <p class="mt-0.5 text-[#667085] truncate" title="{{ implode(', ', $refs) }}">{{ implode(', ', $refs) }}</p>
                    @else
                        <p class="text-[#059669] font-medium">Unused — Safe to delete</p>
                    @endif
                </div>

                <div class="mt-auto flex items-center justify-between pt-2 border-t border-[#F1F3F5]">
                    <label class="inline-flex items-center gap-1.5 text-[12px] text-[#343D48] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ $asset->is_active ? 'checked' : '' }} class="rounded border-[#D1D5DB] text-[#181D23]">
                        Enabled
                    </label>
                    <div class="flex items-center gap-1.5">
                        <button type="submit" class="btn-primary h-8 px-3 text-[12px]">Save</button>
                        <button type="button"
                                @if(count($refs) > 0) disabled title="Cannot delete while used by website sections" @else onclick="if(confirm('Delete this unused photograph permanently?')) document.getElementById('del-asset-{{ $asset->id }}').submit();" @endif
                                class="btn-secondary h-8 px-2.5 text-[12px] {{ count($refs) > 0 ? 'opacity-40 cursor-not-allowed' : 'text-[#DC2626]' }}">
                            Delete
                        </button>
                    </div>
                </div>
            </form>
            <form id="del-asset-{{ $asset->id }}" method="POST" action="{{ route('admin.website.media.destroy', $asset) }}" class="hidden">@csrf @method('DELETE')</form>
        </div>
    @empty
        <div class="md:col-span-3 card p-10 text-center text-[#667085]">No photographs match your filter. Upload new photographs above.</div>
    @endforelse
</div>

@if($assets->hasPages())
    <div class="mt-5">{{ $assets->links() }}</div>
@endif
@endsection
