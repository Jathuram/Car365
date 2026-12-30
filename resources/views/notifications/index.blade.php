@extends($layout)
@section('title', 'Notifications')
@section('header', 'Notifications')
@section('content')
<div class="mx-auto max-w-4xl py-6 px-4 sm:px-0">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg font-bold text-[#181D23]">Notification Centre</h2>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn-secondary text-xs">Mark All Read</button></form>
    </div>
    <div class="card divide-y divide-[#E5E7EB]">
        @forelse($notifications as $n)
            <div class="flex items-start justify-between gap-4 p-4 {{ $n->read_at ? 'opacity-75' : 'bg-[#F9FAFB]' }}">
                <div>
                    <p class="text-sm font-semibold text-[#181D23]">{{ $n->data['title'] ?? 'Notification' }}</p>
                    <p class="text-sm text-[#475467] mt-0.5">{{ $n->data['message'] ?? '' }}</p>
                    <p class="text-xs text-[#9CA3AF] mt-1">{{ $n->created_at->format('d M Y H:i') }} ({{ $n->created_at->diffForHumans() }})</p>
                </div>
                <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf
                    <button class="btn-secondary text-xs">{{ !empty($n->data['url']) ? 'View' : 'Mark Read' }}</button>
                </form>
            </div>
        @empty
            <p class="p-8 text-center text-sm text-[#667085]">You have no notifications yet.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection
