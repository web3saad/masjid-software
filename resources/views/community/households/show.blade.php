@php($household = $this->household)
<div class="min-w-0 overflow-x-clip">
    <x-ui.page-header :title="$household->code.' · '.($household->head?->displayName() ?? $household->house_name ?? '')" :subtitle="collect([$household->house_name, $household->address_line, $household->area?->name])->filter()->implode(', ')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.households.index') }}" wire:navigate class="hover:text-ink">{{ __('households.title') }}</a> /
        </x-slot:breadcrumbs>
        @can('residents.manage')
            @if ($household->status !== \App\Modules\Community\Enums\HouseholdStatus::Archived)
                <x-ui.button variant="secondary" icon="user-plus" :href="route('jamaat.residents.create', ['household' => $household->id])" wire:navigate>{{ __('households.actions.add_member') }}</x-ui.button>
            @endif
        @endcan
        @can('households.manage')
            <x-ui.button variant="secondary" icon="pencil" :href="route('jamaat.households.edit', $household)" wire:navigate>{{ __('common.actions.edit') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    @if (! $household->head_resident_id && $household->status !== \App\Modules\Community\Enums\HouseholdStatus::Archived)
        <x-ui.alert tone="warning" class="mb-6">{{ __('households.no_head_warning') }}</x-ui.alert>
    @endif

    <div class="grid gap-4 lg:grid-cols-3 lg:gap-6">
        <div class="min-w-0 space-y-4 lg:col-span-2 lg:space-y-6">
            <x-ui.card :title="__('households.sections.members')" :padded="false">
                <ul class="divide-y divide-line md:hidden">
                    @forelse ($this->members as $member)
                        <li wire:key="mm-{{ $member->id }}">
                            <a href="{{ route('jamaat.residents.show', $member) }}" wire:navigate class="flex items-center gap-3 px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-base font-medium text-ink">{{ $member->displayName() }}</p>
                                    <p class="truncate text-xs text-ink-subtle">{{ collect([$member->relation_to_head?->label(), $member->gender->label(), $member->age() !== null ? $member->age() : null])->filter()->implode(' · ') }}</p>
                                    @if ($member->status->value !== 'active')<x-ui.badge :enum="$member->status" class="mt-1" />@endif
                                </div>
                                <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-ink-subtle" />
                            </a>
                        </li>
                    @empty
                        <li><x-ui.empty-state compact icon="users" :title="__('households.no_members')" /></li>
                    @endforelse
                </ul>
                <x-ui.table class="max-md:hidden">
                    <x-slot:head>
                        <x-ui.th>{{ __('residents.fields.full_name') }}</x-ui.th>
                        <x-ui.th>{{ __('residents.fields.relation_to_head') }}</x-ui.th>
                        <x-ui.th class="hidden sm:table-cell">{{ __('residents.fields.age') }}</x-ui.th>
                        <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                    </x-slot:head>
                    @forelse ($this->members as $member)
                        <tr wire:key="m-{{ $member->id }}">
                            <x-ui.td>
                                <a href="{{ route('jamaat.residents.show', $member) }}" wire:navigate class="font-medium text-ink hover:text-brand-700">{{ $member->displayName() }}</a>
                                <p class="text-xs text-ink-muted">{{ $member->code }} · {{ $member->gender->label() }}</p>
                            </x-ui.td>
                            <x-ui.td>{{ $member->relation_to_head?->label() ?? '—' }}</x-ui.td>
                            <x-ui.td class="hidden sm:table-cell">{{ $member->age() ?? '—' }}</x-ui.td>
                            <x-ui.td><x-ui.badge :enum="$member->status" /></x-ui.td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-ui.empty-state compact icon="users" :title="__('households.no_members')" /></td></tr>
                    @endforelse
                </x-ui.table>
            </x-ui.card>

            @can('accounts.view')
                <x-ui.card :title="__('households.sections.contributions')" :padded="false">
                    <x-slot:actions>
                        <span class="text-xs text-ink-muted">{{ __('households.outstanding') }}:</span>
                        <span class="tabular font-semibold {{ (float) $this->outstanding > 0 ? 'text-danger-700' : 'text-ink' }}">{{ money($this->outstanding) }}</span>
                        @if (Route::has('jamaat.accounts.income.create'))
                            @can('accounts.record')
                                <x-ui.button size="sm" variant="secondary" icon="plus" :href="route('jamaat.accounts.income.create', ['household' => $household->id])" wire:navigate>{{ __('households.actions.record_payment') }}</x-ui.button>
                            @endcan
                        @endif
                    </x-slot:actions>
                    @if ($this->transactions->isEmpty())
                        <x-ui.empty-state compact icon="wallet" :title="__('households.no_transactions')" />
                    @else
                        <ul class="divide-y divide-line md:hidden">
                            @foreach ($this->transactions as $txn)
                                <li wire:key="tm-{{ $txn->id }}" class="flex items-start gap-3 px-4 py-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-base font-medium text-ink">{{ $txn->categoryName() ?? $txn->type->label() }}</p>
                                        <p class="truncate text-xs text-ink-subtle">{{ $txn->transaction_date->translatedFormat('d M Y') }}</p>
                                        @if ($txn->status->value !== 'posted')<x-ui.badge :enum="$txn->status" class="mt-1" />@endif
                                    </div>
                                    <p class="tabular shrink-0 text-base font-semibold text-ink">{{ money($txn->amount) }}</p>
                                </li>
                            @endforeach
                        </ul>
                        <x-ui.table class="max-md:hidden">
                            @foreach ($this->transactions as $txn)
                                <tr wire:key="t-{{ $txn->id }}">
                                    <x-ui.td class="whitespace-nowrap text-ink-muted">{{ $txn->transaction_date->translatedFormat('d M Y') }}</x-ui.td>
                                    <x-ui.td>
                                        @if (Route::has('jamaat.accounts.transactions.show'))
                                            <a href="{{ route('jamaat.accounts.transactions.show', $txn) }}" wire:navigate class="hover:text-brand-700">{{ $txn->categoryName() ?? $txn->type->label() }}</a>
                                        @else
                                            {{ $txn->categoryName() ?? $txn->type->label() }}
                                        @endif
                                        <p class="text-xs text-ink-muted">{{ $txn->voucher_no ?? '—' }}</p>
                                    </x-ui.td>
                                    <x-ui.td><x-ui.badge :enum="$txn->status" /></x-ui.td>
                                    <x-ui.td align="right" class="font-semibold">{{ money($txn->amount) }}</x-ui.td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    @endif
                </x-ui.card>
            @endcan
        </div>

        <div class="min-w-0 space-y-4 lg:space-y-6">
            <x-ui.card :title="__('households.sections.details')">
                <dl class="divide-y divide-line">
                    <x-ui.description :label="__('common.labels.status')"><x-ui.badge :enum="$household->status" /></x-ui.description>
                    <x-ui.description :label="__('households.fields.head')">{{ $household->head?->displayName() ?? '—' }}</x-ui.description>
                    <x-ui.description :label="__('households.fields.house_number')">{{ $household->house_number ?? '—' }}</x-ui.description>
                    <x-ui.description :label="__('households.fields.post_office')">{{ $household->post_office ?? '—' }} {{ $household->pin_code }}</x-ui.description>
                    <x-ui.description :label="__('households.fields.mobile')">{{ $household->mobile ?? $household->head?->mobile ?? '—' }}</x-ui.description>
                    <x-ui.description :label="__('households.fields.monthly_contribution')">{{ $household->monthly_contribution !== null ? money($household->monthly_contribution) : '—' }}</x-ui.description>
                    <x-ui.description :label="__('households.fields.registration_date')">{{ $household->registration_date->translatedFormat('d M Y') }}</x-ui.description>
                    @if ($household->notes)
                        <x-ui.description :label="__('common.labels.notes')">{{ $household->notes }}</x-ui.description>
                    @endif
                </dl>
            </x-ui.card>

            @can('households.manage')
                @if ($household->status !== \App\Modules\Community\Enums\HouseholdStatus::Archived && $this->members->isNotEmpty())
                    <x-ui.card :title="__('households.sections.change_head')">
                        <form wire:submit="changeHead" class="space-y-3">
                            <select wire:model="newHeadId" class="control" aria-label="{{ __('households.fields.head') }}">
                                <option value="">{{ __('common.labels.select') }}</option>
                                @foreach ($this->members->where('status', '!=', \App\Modules\Community\Enums\ResidentStatus::Deceased) as $member)
                                    <option value="{{ $member->id }}">{{ $member->full_name }}</option>
                                @endforeach
                            </select>
                            <x-ui.button type="submit" variant="secondary" size="sm" loading="changeHead">{{ __('households.actions.set_head') }}</x-ui.button>
                        </form>
                    </x-ui.card>
                @endif

                <x-ui.card :title="__('households.sections.status')">
                    <div class="flex flex-wrap gap-2">
                        @if ($household->status === \App\Modules\Community\Enums\HouseholdStatus::Active)
                            <x-ui.button size="sm" variant="secondary" wire:click="setStatus('inactive')">{{ __('households.actions.mark_inactive') }}</x-ui.button>
                        @else
                            <x-ui.button size="sm" variant="secondary" wire:click="setStatus('active')">{{ __('households.actions.mark_active') }}</x-ui.button>
                        @endif
                        @can('households.archive')
                            @if ($household->status !== \App\Modules\Community\Enums\HouseholdStatus::Archived)
                                <x-ui.button size="sm" variant="danger-ghost" icon="archive" wire:click="$set('showArchive', true)">{{ __('households.actions.archive') }}</x-ui.button>
                            @endif
                        @endcan
                    </div>
                </x-ui.card>
            @endcan
        </div>
    </div>

    <x-ui.modal wire:model="showArchive" :title="__('households.actions.archive')">
        <p class="mb-3 text-sm text-ink-muted">{{ __('households.archive_help') }}</p>
        <x-form.field :label="__('common.labels.reason')" for="archiveReason" required>
            <x-form.textarea name="archiveReason" wire:model="archiveReason" rows="2" />
        </x-form.field>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('showArchive', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button variant="danger" wire:click="archive" loading="archive">{{ __('households.actions.archive') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
