<div>
    <x-ui.page-header :title="__('audit.title')" :subtitle="__('audit.subtitle')" />
    @include('admin.partials.audit-tabs', ['active' => 'audit'])

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <select wire:model.live="event" class="control w-auto" aria-label="{{ __('audit.fields.event') }}">
                <option value="">{{ __('audit.filters.all_events') }}</option>
                @foreach ($this->options['events'] as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="subject" class="control w-auto" aria-label="{{ __('audit.fields.subject') }}">
                <option value="">{{ __('audit.filters.all_records') }}</option>
                @foreach ($this->options['subjects'] as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="user" class="control w-auto" aria-label="{{ __('audit.fields.user') }}">
                <option value="">{{ __('audit.filters.all_users') }}</option>
                @foreach ($this->options['users'] as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" wire:model.live="from" class="control w-auto" aria-label="{{ __('reports.filters.from') }}">
            <input type="date" wire:model.live="to" class="control w-auto" aria-label="{{ __('reports.filters.to') }}">
        </x-ui.filter-bar>

        <ul class="divide-y divide-line" wire:loading.class="opacity-60">
            @forelse ($this->logs as $log)
                <li wire:key="log-{{ $log->id }}" class="px-5 py-3 text-sm">
                    <button type="button" wire:click="toggle({{ $log->id }})" class="flex w-full flex-wrap items-baseline gap-x-2 text-left">
                        <span class="font-medium text-ink">{{ $log->user?->name ?? __('audit.system') }}</span>
                        <span>{{ __('audit.events.'.$log->event) }}</span>
                        @if ($log->auditable_type)
                            <span class="text-ink-muted">{{ __('audit.subjects.'.$log->auditable_type) }} #{{ $log->auditable_id }}</span>
                        @endif
                        <span class="ml-auto text-xs text-ink-subtle">{{ $log->created_at->translatedFormat('d M Y, h:i A') }}</span>
                    </button>
                    @if ($log->reason)
                        <p class="mt-1 text-xs text-ink-muted">{{ __('common.labels.reason') }}: {{ $log->reason }}</p>
                    @endif
                    @if ($expanded === $log->id)
                        <div class="mt-2 grid gap-2 rounded-md bg-surface-warm p-3 text-xs sm:grid-cols-2">
                            <div>
                                <p class="mb-1 font-semibold">{{ __('audit.fields.before') }}</p>
                                <pre class="whitespace-pre-wrap break-all font-mono">{{ $log->old_values ? json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                            </div>
                            <div>
                                <p class="mb-1 font-semibold">{{ __('audit.fields.after') }}</p>
                                <pre class="whitespace-pre-wrap break-all font-mono">{{ $log->new_values ? json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                            </div>
                            <p class="text-ink-muted sm:col-span-2">{{ $log->ip_address }} · {{ \Illuminate\Support\Str::limit($log->user_agent, 90) }}</p>
                        </div>
                    @endif
                </li>
            @empty
                <li><x-ui.empty-state icon="scroll-text" :title="__('audit.empty')" /></li>
            @endforelse
        </ul>
        {{ $this->logs->links() }}
    </x-ui.card>
</div>
