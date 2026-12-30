@extends('layouts.admin')
@section('title', 'Blog & Travel Guides')
@section('header', 'Blog Posts & Travel Guides')
@section('breadcrumb', 'Storefront / Blogs')
@section('content')
<div class="space-y-5">
    <form method="POST" action="{{ route('admin.blogs.store') }}" class="card p-5 space-y-3">
        @csrf
        <h2 class="text-[15px] font-semibold text-[#181D23]">Publish New Article</h2>
        <div class="grid gap-3 sm:grid-cols-4">
            <div class="sm:col-span-2"><label class="form-label text-[12px]">Title *</label><input name="title" required class="form-input h-9"></div>
            <div><label class="form-label text-[12px]">Category *</label><input name="category" required value="Travel Guide" class="form-input h-9"></div>
            <div><label class="form-label text-[12px]">Read Time (mins)</label><input type="number" name="read_time_minutes" value="5" class="form-input h-9"></div>
            <div class="sm:col-span-4"><label class="form-label text-[12px]">Short Excerpt *</label><input name="excerpt" required class="form-input h-9"></div>
            <div class="sm:col-span-4"><label class="form-label text-[12px]">Content * (Use ### for section headings)</label><textarea name="content" rows="4" required class="form-input"></textarea></div>
        </div>
        <button class="btn-primary">Publish Article</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB]">
            <thead><tr><th class="th">Title</th><th class="th">Category</th><th class="th">Published</th><th class="th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-[#F1F3F5]">
                @forelse($posts as $post)
                    <tr class="hover:bg-[#F9FAFB]">
                        <td class="td"><a href="{{ route('pages.blogs.show', $post->slug) }}" target="_blank" class="font-semibold text-[#181D23] hover:text-[#2563EB]">{{ $post->title }}</a></td>
                        <td class="td text-[12px]">{{ $post->category }}</td>
                        <td class="td text-[12px] text-[#667085]">{{ $post->published_at?->format('d M Y') }}</td>
                        <td class="td text-right"><form method="POST" action="{{ route('admin.blogs.destroy', $post) }}" onsubmit="return confirm('Delete post?')">@csrf @method('DELETE')<button class="text-[12px] font-medium text-[#DC2626] hover:underline">Delete</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="td text-center py-8 text-[#667085]">No blog posts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $posts->links() }}</div>
</div>
@endsection
