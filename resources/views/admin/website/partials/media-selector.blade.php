@php
    $inputId = $inputId ?? 'media_' . uniqid();
    $mediaFieldName = $mediaFieldName ?? 'media_asset_id';
    $uploadFieldName = $uploadFieldName ?? 'photo_upload';
    $altFieldName = $altFieldName ?? null;
    $currentAsset = $currentAsset ?? null;
    $currentUrl = $currentAsset ? $currentAsset->url : ($fallbackUrl ?? '');
    $currentFocal = $currentAsset ? $currentAsset->focal_style : 'object-position: 50% 50%;';
    $currentId = $currentAsset ? $currentAsset->id : '';
    $currentTitle = $currentAsset ? $currentAsset->title : 'Current photograph';
    $library = $library ?? collect();
    $aspectClass = $aspectClass ?? 'h-44';
@endphp

<div x-data="{
        modalOpen: false,
        search: '',
        selectedId: '{{ $currentId }}',
        previewUrl: '{{ $currentUrl }}',
        previewFocal: '{{ $currentFocal }}',
        previewLabel: '{{ addslashes($currentTitle) }}',
        handleFile(e) {
            const file = e.target.files[0];
            if (!file) return;
            this.selectedId = '';
            this.previewLabel = 'New upload: ' + file.name;
            this.previewFocal = 'object-position: 50% 50%;';
            const reader = new FileReader();
            reader.onload = (ev) => { this.previewUrl = ev.target.result; };
            reader.readAsDataURL(file);
        },
        pickAsset(id, url, title, focal) {
            this.selectedId = id;
            this.previewUrl = url;
            this.previewLabel = title;
            this.previewFocal = focal;
            if (this.$refs.fileInput) this.$refs.fileInput.value = '';
            this.modalOpen = false;
        }
    }" class="space-y-2.5">
    @if(!empty($label))
        <label class="label">{{ $label }}</label>
    @endif

    <div class="rounded-[10px] border border-[#E5E7EB] bg-[#F9FAFB] p-3">
        <div class="relative overflow-hidden rounded-[8px] border border-[#E5E7EB] bg-[#F1F3F5] {{ $aspectClass }}">
            <template x-if="previewUrl">
                <img :src="previewUrl" :style="previewFocal" alt="Preview" class="h-full w-full object-cover">
            </template>
            <template x-if="!previewUrl">
                <div class="flex h-full items-center justify-center text-[12px] text-[#667085]">No photograph selected</div>
            </template>
        </div>

        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
            <p class="text-[12px] text-[#475467] truncate max-w-[220px]" x-text="previewLabel"></p>
            <div class="flex items-center gap-2">
                <label class="btn-secondary h-8 px-2.5 text-[12px] cursor-pointer">
                    Upload New
                    <input x-ref="fileInput" type="file" name="{{ $uploadFieldName }}" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="hidden" @change="handleFile($event)">
                </label>
                <button type="button" @click="modalOpen = true" class="btn-secondary h-8 px-2.5 text-[12px]">
                    Choose Library
                </button>
            </div>
        </div>
        <input type="hidden" name="{{ $mediaFieldName }}" :value="selectedId">

        @if($altFieldName)
            <div class="mt-2.5">
                <input type="text" name="{{ $altFieldName }}" value="{{ $currentAsset?->alt_text ?? '' }}" placeholder="Alt text for accessibility & SEO (when uploading new)" class="input h-8 text-[12px]">
            </div>
        @endif
    </div>

    <!-- Media Library Picker Modal -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#181D23]/50 p-4" @keydown.escape.window="modalOpen = false">
        <div @click.outside="modalOpen = false" class="flex max-h-[85vh] w-full max-w-4xl flex-col rounded-[12px] border border-[#E5E7EB] bg-white shadow-xl overflow-hidden">
            <div class="flex items-center justify-between border-b border-[#E5E7EB] px-5 py-3.5">
                <div>
                    <h3 class="text-[15px] font-semibold text-[#181D23]">Select Photograph from Media Library</h3>
                    <p class="text-[12px] text-[#667085]">Choose an existing optimized WebP photograph</p>
                </div>
                <button type="button" @click="modalOpen = false" class="rounded-lg p-1.5 text-[#667085] hover:bg-[#F1F3F5]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="border-b border-[#E5E7EB] bg-[#F9FAFB] px-5 py-2.5">
                <input type="search" x-model="search" placeholder="Search photographs by title or category..." class="input h-9 text-[13px]">
            </div>

            <div class="flex-1 overflow-y-auto p-5">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                    @foreach($library as $asset)
                        <button type="button"
                                x-show="!search || '{{ strtolower(addslashes($asset->title . ' ' . $asset->category . ' ' . $asset->alt_text)) }}'.includes(search.toLowerCase())"
                                @click="pickAsset('{{ $asset->id }}', '{{ $asset->url }}', '{{ addslashes($asset->title) }}', '{{ $asset->focal_style }}')"
                                :class="String(selectedId) === '{{ $asset->id }}' ? 'ring-2 ring-[#181D23] border-[#181D23]' : 'border-[#E5E7EB] hover:border-[#343D48]'"
                                class="group flex flex-col overflow-hidden rounded-[8px] border bg-white text-left transition">
                            <div class="h-28 w-full overflow-hidden bg-[#F1F3F5]">
                                <img src="{{ $asset->thumbnail_url }}" style="{{ $asset->focal_style }}" alt="{{ $asset->alt_text }}" loading="lazy" class="h-full w-full object-cover">
                            </div>
                            <div class="p-2">
                                <p class="text-[12px] font-medium text-[#181D23] truncate">{{ $asset->title }}</p>
                                <p class="text-[11px] text-[#667085] uppercase">{{ $asset->category }}</p>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
