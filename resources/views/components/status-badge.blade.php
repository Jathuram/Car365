@props(['status'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-medium capitalize whitespace-nowrap leading-4 ' . status_badge_class($status)]) }}>
    {{ $slot->isNotEmpty() ? $slot : str_replace('_', ' ', $status) }}
</span>
