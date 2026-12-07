@php($t = $this->transaction)
<div>
    <x-ui.page-header :title="($t->voucher_no ?? __('accounting.transactions.pending_title')).' · '.($t->categoryName() ?? $t->type->label())" :subtitle="money($t->amount).' · '.$t->transaction_date->translatedFormat('d M Y')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.accounts.transactions.index') }}" wire:navigate class="hover:text-ink">{{ __('accounting.transactions.title') }}</a> /
        </x-slot:breadcrumbs>
        @if ($t->voucher_no && in_array($t->type->value, ['income', 'expense']))
            <x-ui.button variant="secondary" icon="printer" :href="route('jamaat.accounts.'.($t->type->value === 'income' ? 'receipt' : 'voucher'), $t)" target="_blank">
                {{ $t->type->value === 'income' ? __('accounting.actions.print_receipt') : __('accounting.actions.print_voucher') }}
            </x-ui.button>
        @endif
        @if ($this->canApprove)
            <x-ui.button variant="secondary" icon="x" wire:click="$set('showReject', true)">{{ __('common.actions.reject') }}</x-ui.button>
            <x-ui.button icon="check" wire:click="approve" loading="approve">{{ __('common.actions.approve') }}</x-ui.button>
        @endif
        @if ($t->status === \App\Modules\Accounting\Enums\TransactionStatus::Posted && $t->type !== \App\Modules\Accounting\Enums\TransactionType::Reversal)
            @can('accounts.reverse')
                <x-ui.button variant="danger-ghost" icon="undo-2" wire:click="$set('showReverse', true)">{{ __('accounting.actions.reverse') }}</x-ui.button>
            @endcan
        @endif
    </x-ui.page-header>

    @if ($t->status === \App\Modules\Accounting\Enums\TransactionStatus::PendingApproval && ! $this->canApprove)
        <x-ui.alert tone="warning" class="mb-6">{{ __('accounting.awaiting_other_approver') }}</x-ui.alert>
    @endif
    @if ($t->status === \App\Modules\Accounting\Enums\TransactionStatus::Rejected)
        <x-ui.alert tone="danger" class="mb-6" :title="__('accounting.rejected_title')">{{ $t->rejection_reason }}</x-ui.alert>
    @endif
    @if ($t->reversal)
        <x-ui.alert tone="warning" class="mb-6">
            {{ __('accounting.reversed_by') }} <a href="{{ route('jamaat.accounts.transactions.show', $t->reversal) }}" wire:navigate class="font-semibold underline">{{ $t->reversal->voucher_no }}</a> — {{ $t->reversal->reversal_reason }}
        </x-ui.alert>
    @endif
    @if ($t->reverses)
        <x-ui.alert tone="info" class="mb-6">
            {{ __('accounting.reverses') }} <a href="{{ route('jamaat.accounts.transactions.show', $t->reverses) }}" wire:navigate class="font-semibold underline">{{ $t->reverses->voucher_no }}</a> — {{ $t->reversal_reason }}
        </x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card :title="__('common.labels.details')">
                <dl class="grid gap-x-6 sm:grid-cols-2">
                    <x-ui.description :label="__('common.labels.type')"><x-ui.badge :enum="$t->type" /></x-ui.description>
                    <x-ui.description :label="__('common.labels.status')"><x-ui.badge :enum="$t->status" /></x-ui.description>
                    <x-ui.description :label="__('common.labels.amount')"><span class="tabular font-semibold">{{ money($t->amount) }}</span></x-ui.description>
                    <x-ui.description :label="__('common.labels.date')">{{ $t->transaction_date->translatedFormat('d M Y') }} · {{ $t->financialYear->label }}</x-ui.description>
                    <x-ui.description :label="__('accounting.fields.account')">{{ $t->account?->name }}@if ($t->toAccount) → {{ $t->toAccount->name }}@endif</x-ui.description>
                    <x-ui.description :label="__('accounting.fields.fund')">{{ $t->fund?->name }}@if ($t->toFund) → {{ $t->toFund->name }}@endif</x-ui.description>
                    @if ($t->categoryName())<x-ui.description :label="__('common.labels.category')">{{ $t->categoryName() }}</x-ui.description>@endif
                    <x-ui.description :label="__('accounting.fields.payment_method')">{{ $t->payment_method->label() }}@if ($t->reference_no) · {{ $t->reference_no }}@endif</x-ui.description>
                    @if ($t->household)
                        <x-ui.description :label="__('residents.fields.household')">
                            <a href="{{ route('jamaat.households.show', $t->household) }}" wire:navigate class="text-brand-700 hover:underline">{{ $t->household->code }}</a> · {{ $t->household->head?->full_name }}
                        </x-ui.description>
                    @endif
                    @if ($t->party_name)<x-ui.description :label="__('accounting.fields.party')">{{ $t->party_name }}</x-ui.description>@endif
                    @if ($t->welfarePayment)
                        <x-ui.description :label="__('welfare.title')">
                            <a href="{{ route('jamaat.welfare.show', $t->welfarePayment->request) }}" wire:navigate class="text-brand-700 hover:underline">{{ $t->welfarePayment->request->request_no }}</a>
                        </x-ui.description>
                    @endif
                    <x-ui.description :label="__('common.labels.description')" class="sm:col-span-2">{{ $t->description ?: '—' }}</x-ui.description>
                    <x-ui.description :label="__('common.labels.created_by')">{{ $t->creator?->name ?? '—' }} · {{ $t->created_at->translatedFormat('d M Y, h:i A') }}</x-ui.description>
                    @if ($t->approver)<x-ui.description :label="__('accounting.fields.approved_by')">{{ $t->approver->name }} · {{ $t->approved_at?->translatedFormat('d M Y, h:i A') }}</x-ui.description>@endif
                </dl>
            </x-ui.card>

            @if ($t->ledgerEntries->isNotEmpty())
                <x-ui.card :title="__('accounting.ledger_entries')" :padded="false">
                    <x-ui.table>
                        <x-slot:head>
                            <x-ui.th>{{ __('accounting.fields.account') }}</x-ui.th>
                            <x-ui.th>{{ __('accounting.fields.fund') }}</x-ui.th>
                            <x-ui.th align="right">{{ __('common.labels.amount') }}</x-ui.th>
                        </x-slot:head>
                        @foreach ($t->ledgerEntries as $entry)
                            <tr>
                                <x-ui.td>{{ $entry->account->name }}</x-ui.td>
                                <x-ui.td>{{ $entry->fund->name }}</x-ui.td>
                                <x-ui.td align="right" @class(['font-semibold', 'text-brand-700' => $entry->amount > 0, 'text-danger-700' => $entry->amount < 0])>{{ money($entry->amount) }}</x-ui.td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                </x-ui.card>
            @endif

            @if ($t->contributionAllocations->isNotEmpty())
                <x-ui.card :title="__('accounting.allocated_to_months')">
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($t->contributionAllocations as $alloc)
                            <li><x-ui.badge tone="success">{{ $alloc->due->period->translatedFormat('M Y') }}: {{ money($alloc->amount) }}</x-ui.badge></li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6">
            <x-ui.card :title="__('accounting.fields.attachments')" :padded="false">
                @can('accounts.record')
                    <form wire:submit="uploadAttachment" class="flex flex-wrap items-center gap-2 border-b border-line px-5 py-3">
                        <input type="file" wire:model="attachment" accept=".pdf,image/*" class="min-w-0 flex-1 text-xs text-ink-muted file:mr-2 file:rounded-md file:border-0 file:bg-surface-warm file:px-2 file:py-1.5 file:text-xs">
                        <x-ui.button type="submit" size="sm" icon="upload" loading="uploadAttachment">{{ __('residents.documents.upload') }}</x-ui.button>
                        @error('attachment')<p class="w-full text-xs text-danger-700">{{ $message }}</p>@enderror
                    </form>
                @endcan
                @forelse ($this->attachments as $file)
                    <div class="flex items-center gap-2 px-5 py-2.5 text-sm" wire:key="att-{{ $file->id }}">
                        <a href="{{ route('files.show', $file) }}" target="_blank" class="min-w-0 flex-1 truncate text-brand-700 hover:underline">{{ $file->original_name }}</a>
                        @can('accounts.record')
                            <x-ui.confirm action="deleteAttachment" :params="[$file->id]" button-variant="ghost" size="sm" icon="trash-2" :title="__('residents.documents.delete_title')" :message="__('residents.documents.delete_text')"><span class="sr-only">{{ __('common.actions.delete') }}</span></x-ui.confirm>
                        @endcan
                    </div>
                @empty
                    <x-ui.empty-state compact icon="paperclip" :title="__('accounting.no_attachments')" />
                @endforelse
            </x-ui.card>

            <x-ui.card :title="__('accounting.history')" :padded="false">
                <ul class="divide-y divide-line">
                    @foreach ($t->approvals->sortBy('id') as $step)
                        <li class="px-5 py-2.5 text-sm">
                            <p class="font-medium text-ink">{{ __('accounting.steps.'.$step->action) }}</p>
                            <p class="text-xs text-ink-muted">{{ $step->actor?->name }} · {{ $step->acted_at->translatedFormat('d M Y, h:i A') }}</p>
                            @if ($step->comment)<p class="text-xs text-ink-muted">{{ $step->comment }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>

    <x-ui.modal wire:model="showReject" :title="__('common.actions.reject')">
        <x-form.field :label="__('common.labels.reason')" for="rejectReason" required>
            <x-form.textarea name="rejectReason" wire:model="rejectReason" rows="2" />
        </x-form.field>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('showReject', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button variant="danger" wire:click="reject" loading="reject">{{ __('common.actions.reject') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal wire:model="showReverse" :title="__('accounting.actions.reverse')">
        <p class="mb-3 text-sm text-ink-muted">{{ __('accounting.reverse_help') }}</p>
        <x-form.field :label="__('common.labels.reason')" for="reverseReason" required>
            <x-form.textarea name="reverseReason" wire:model="reverseReason" rows="2" />
        </x-form.field>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('showReverse', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button variant="danger" wire:click="reverse" loading="reverse">{{ __('accounting.actions.reverse') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
