<div>
    <x-ui.page-header :title="__('audit.title')" :subtitle="__('audit.subtitle')" />
    @include('admin.partials.audit-tabs', ['active' => 'logins'])

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <x-ui.search :placeholder="__('audit.filters.login_search')" />
            <select wire:model.live="event" class="control w-auto" aria-label="{{ __('audit.fields.event') }}">
                <option value="">{{ __('audit.filters.all_events') }}</option>
                @foreach (\App\Core\Auth\LoginEvent::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </x-ui.filter-bar>
        <x-ui.table wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('common.labels.date') }}</x-ui.th>
                <x-ui.th>{{ __('audit.fields.user') }}</x-ui.th>
                <x-ui.th>{{ __('audit.fields.event') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('audit.fields.ip') }}</x-ui.th>
                <x-ui.th class="hidden lg:table-cell">{{ __('audit.fields.device') }}</x-ui.th>
            </x-slot:head>
            @forelse ($this->entries as $e)
                <tr wire:key="lh-{{ $e->id }}">
                    <x-ui.td class="whitespace-nowrap text-ink-muted">{{ $e->created_at->translatedFormat('d M Y, h:i A') }}</x-ui.td>
                    <x-ui.td>{{ $e->user?->name ?? $e->username_attempted ?? '—' }} @if ($e->user)<span class="font-mono text-xs text-ink-muted">{{ $e->user->username }}</span>@endif</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$e->event" /></x-ui.td>
                    <x-ui.td class="hidden font-mono text-xs md:table-cell">{{ $e->ip_address }}</x-ui.td>
                    <x-ui.td class="hidden max-w-xs truncate text-xs text-ink-muted lg:table-cell">{{ $e->user_agent }}</x-ui.td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state icon="log-in" :title="__('audit.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $this->entries->links() }}
    </x-ui.card>
</div>
