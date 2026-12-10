<div>
    <x-ui.page-header :title="__('accounting.collections.title')" :subtitle="__('accounting.collections.special.subtitle')" compact>
        @can('accounts.record')
            <x-ui.button icon="plus" wire:click="create">{{ __('accounting.collections.actions.new') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <x-collections.tabs active="special" />

    <div class="mb-4 flex gap-2">
        @foreach (['open' => 'accounting.collections.special.open', 'closed' => 'accounting.collections.special.closed', 'all' => 'accounting.collections.filters.all'] as $value => $label)
            <button type="button" wire:click="$set('status', '{{ $value }}')"
                    @class(['rounded-full px-3 py-1 text-xs font-medium', 'bg-brand-900 text-white' => $status === $value, 'border border-line-strong text-ink-muted hover:text-ink' => $status !== $value])>{{ __($label) }}</button>
        @endforeach
    </div>

    @if ($this->collections->isEmpty())
        <x-ui.card>
            <x-ui.empty-state icon="hand-coins" :title="__('accounting.collections.special.empty')" :description="__('accounting.collections.special.empty_text')">
                @can('accounts.record')
                    <x-ui.button icon="plus" wire:click="create">{{ __('accounting.collections.actions.new') }}</x-ui.button>
                @endcan
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->collections as $c)
                @php($expected = (float) $c->expected)
                @php($percent = $expected > 0 ? min(100, round((float) $c->collected / $expected * 100)) : 0)
                <a href="{{ route('jamaat.collections.show', $c) }}" wire:navigate wire:key="c-{{ $c->id }}"
                   class="group flex flex-col rounded-xl border border-line bg-surface p-5 shadow-xs transition hover:border-brand-200 hover:shadow-pop">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-ink group-hover:text-brand-800">{{ $c->name }}</p>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                {{ __('accounting.collections.special.per_household', ['amount' => money($c->default_amount)]) }}
                                @if ($c->due_date) · {{ __('accounting.collections.special.due_by', ['date' => $c->due_date->translatedFormat('d M Y')]) }}@endif
                            </p>
                        </div>
                        <span @class(['shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium', 'bg-brand-50 text-brand-800' => $c->isOpen(), 'bg-surface-warm text-ink-muted' => ! $c->isOpen()])>
                            {{ __($c->isOpen() ? 'accounting.collections.special.open' : 'accounting.collections.special.closed') }}
                        </span>
                    </div>
                    <div class="mt-5 flex items-end justify-between">
                        <div>
                            <p class="tabular text-xl font-semibold text-ink">{{ money($c->collected ?? 0) }}</p>
                            <p class="text-xs text-ink-muted">{{ __('accounting.collections.special.of_expected', ['amount' => money($c->expected ?? 0)]) }}</p>
                        </div>
                        <p class="text-xs text-ink-muted">{{ __('accounting.collections.summary.of', ['paid' => num($c->paid_count), 'total' => num($c->households_count)]) }}</p>
                    </div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-line"><div class="h-full rounded-full bg-brand-600" style="width: {{ $percent }}%"></div></div>
                </a>
            @endforeach
        </div>
    @endif

    <x-ui.modal wire:model="showCreate" :title="__('accounting.collections.actions.new')" maxWidth="lg">
        <form wire:submit="save" id="create-collection" class="space-y-4">
            <x-form.field :label="__('accounting.collections.form.name')" for="form.name" :hint="__('accounting.collections.form.name_hint')" required>
                <x-form.input name="form.name" wire:model="form.name" />
            </x-form.field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.field :label="__('accounting.collections.form.default_amount')" for="form.default_amount" :hint="__('accounting.collections.form.amount_hint')" required>
                    <x-form.input name="form.default_amount" wire:model="form.default_amount" type="number" step="0.01" min="1" inputmode="decimal" />
                </x-form.field>
                <x-form.field :label="__('accounting.collections.form.due_date')" for="form.due_date">
                    <x-form.input name="form.due_date" wire:model="form.due_date" type="date" />
                </x-form.field>
                <x-form.field :label="__('accounting.collections.form.who')" for="form.area">
                    <x-form.select name="form.area" wire:model="form.area" :options="$this->areas" :placeholder="__('accounting.collections.form.all_households')" />
                </x-form.field>
                <x-form.field :label="__('accounting.collections.form.category')" for="form.income_category_id" required>
                    <x-form.select name="form.income_category_id" wire:model="form.income_category_id" :options="$this->categories" />
                </x-form.field>
            </div>
            <x-form.field :label="__('accounting.collections.form.description')" for="form.description">
                <x-form.textarea name="form.description" wire:model="form.description" rows="2" />
            </x-form.field>
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('showCreate', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="create-collection" icon="check" loading="save">{{ __('accounting.collections.form.create') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
