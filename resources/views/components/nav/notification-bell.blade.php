@php($unread = auth()->user()?->unreadNotifications()->count() ?? 0)
<a href="{{ route('notifications') }}" wire:navigate class="relative rounded-md p-2 text-ink-muted hover:bg-surface-warm hover:text-ink"
   aria-label="{{ __('notifications.title') }}{{ $unread ? ' ('.$unread.')' : '' }}">
    <x-ui.icon name="bell" class="size-5" />
    @if ($unread)
        <span class="absolute right-1 top-1 flex min-w-4 items-center justify-center rounded-full bg-danger-600 px-1 text-[10px] font-bold leading-4 text-white">{{ $unread > 9 ? '9+' : $unread }}</span>
    @endif
</a>
