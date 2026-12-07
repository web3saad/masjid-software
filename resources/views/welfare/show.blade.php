@php($r = $this->request)
@php($S = \App\Modules\Welfare\Enums\WelfareStatus::class)
<div>
    <x-ui.page-header :title="$r->request_no.' · '.$r->applicant?->full_name" :subtitle="$r->category->label().' · '.money($r->requested_amount)">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.welfare.index') }}" wire:navigate class="hover:text-ink">{{ __('welfare.title') }}</a> /
        </x-slot:breadcrumbs>
        @if (in_array($r->status, \App\Modules\Welfare\Models\WelfareRequest::OPEN_STATUSES, true))
            @can('welfare.manage')
                <x-ui.button variant="secondary" icon="pencil" :href="route('jamaat.welfare.edit', $r)" wire:navigate>{{ __('common.actions.edit') }}</x-ui.button>
                @if ($r->status === $S::Submitted)
                    <x-ui.button variant="secondary" icon="search-check" wire:click="open('verify')">{{ __('welfare.actions.verify') }}</x-ui.button>
                @endif
            @endcan
            @can('welfare.approve')
                <x-ui.button variant="secondary" icon="x" wire:click="open('reject')">{{ __('common.actions.reject') }}</x-ui.button>
                <x-ui.button icon="check" wire:click="open('approve')">{{ __('common.actions.approve') }}</x-ui.button>
            @endcan
        @endif
        @if (in_array($r->status, [$S::Approved, $S::PartiallyPaid], true))
            @can('welfare.approve')
                @can('accounts.record')
                    <x-ui.button icon="banknote" wire:click="open('pay')">{{ __('welfare.actions.pay') }}</x-ui.button>
                @endcan
            @endcan
        @endif
        @if (in_array($r->status, [$S::Approved, $S::PartiallyPaid, $S::Paid], true))
            @can('welfare.approve')
                <x-ui.button variant="secondary" icon="archive" wire:click="open('close')">{{ __('welfare.actions.close') }}</x-ui.button>
            @endcan
        @endif
    </x-ui.page-header>

    @if ($r->is_confidential)
        <x-ui.alert tone="warning" class="mb-6">{{ __('welfare.confidential_notice') }}</x-ui.alert>
    @endif
    @if ($r->status === $S::Rejected)
        <x-ui.alert tone="danger" class="mb-6" :title="__('welfare.rejected_title')">{{ $r->rejection_reason }}</x-ui.alert>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat :label="__('welfare.fields.requested_amount')" :value="money($r->requested_amount)" icon="hand-heart" />
        <x-ui.stat :label="__('welfare.fields.approved_amount')" :value="$r->approved_amount !== null ? money($r->approved_amount) : '—'" icon="circle-check" />
        <x-ui.stat :label="__('welfare.fields.paid_amount')" :value="money($this->amounts['paid'])" :hint="$this->amounts['remaining'] !== null ? __('welfare.remaining', ['amount' => money($this->amounts['remaining'])]) : null" icon="banknote" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card :title="__('common.labels.details')">
                <dl class="grid gap-x-6 sm:grid-cols-2">
                    <x-ui.description :label="__('common.labels.status')"><x-ui.badge :enum="$r->status" /></x-ui.description>
                    <x-ui.description :label="__('common.labels.category')">{{ $r->category->label() }}</x-ui.description>
                    <x-ui.description :label="__('welfare.fields.applicant')">
                        <a href="{{ route('jamaat.residents.show', $r->applicant) }}" wire:navigate class="text-brand-700 hover:underline">{{ $r->applicant->full_name }}</a>
                        <span class="font-mono text-xs text-ink-muted">{{ $r->applicant->code }}</span>
                    </x-ui.description>
                    <x-ui.description :label="__('residents.fields.household')">
                        <a href="{{ route('jamaat.households.show', $r->household) }}" wire:navigate class="text-brand-700 hover:underline">{{ $r->household->code }}</a> · {{ $r->household->head?->full_name }}
                    </x-ui.description>
                    <x-ui.description :label="__('welfare.fields.description')" class="sm:col-span-2"><span class="whitespace-pre-line">{{ $r->description }}</span></x-ui.description>
                    @if ($r->verification_notes)
                        <x-ui.description :label="__('welfare.fields.verification_notes')" class="sm:col-span-2"><span class="whitespace-pre-line">{{ $r->verification_notes }}</span></x-ui.description>
                    @endif
                    <x-ui.description :label="__('common.labels.created_by')">{{ $r->creator?->name ?? '—' }} · {{ $r->created_at->translatedFormat('d M Y') }}</x-ui.description>
                </dl>
            </x-ui.card>

            <x-ui.card :title="__('welfare.payments')" :padded="false">
                <x-ui.table>
                    <x-slot:head>
                        <x-ui.th>{{ __('accounting.fields.voucher_no') }}</x-ui.th>
                        <x-ui.th>{{ __('common.labels.date') }}</x-ui.th>
                        <x-ui.th align="right">{{ __('common.labels.amount') }}</x-ui.th>
                        <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                    </x-slot:head>
                    @forelse ($r->payments as $p)
                        <tr>
                            <x-ui.td>
                                @can('accounts.view')
                                    <a href="{{ route('jamaat.accounts.transactions.show', $p->transaction) }}" wire:navigate class="font-mono text-brand-700 hover:underline">{{ $p->transaction->voucher_no }}</a>
                                @else
                                    <span class="font-mono">{{ $p->transaction->voucher_no }}</span>
                                @endcan
                            </x-ui.td>
                            <x-ui.td>{{ $p->paid_on->translatedFormat('d M Y') }}</x-ui.td>
                            <x-ui.td align="right" class="tabular">{{ money($p->amount) }}</x-ui.td>
                            <x-ui.td><x-ui.badge :enum="$p->transaction->status" /></x-ui.td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-ui.empty-state compact icon="banknote" :title="__('welfare.no_payments')" /></td></tr>
                    @endforelse
                </x-ui.table>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card :title="__('accounting.fields.attachments')" :padded="false">
                @can('welfare.manage')
                    <form wire:submit="uploadAttachment" class="flex flex-wrap items-center gap-2 border-b border-line px-5 py-3">
                        <input type="file" wire:model="attachment" accept=".pdf,image/*" class="min-w-0 flex-1 text-xs text-ink-muted file:mr-2 file:rounded-md file:border-0 file:bg-surface-warm file:px-2 file:py-1.5 file:text-xs">
                        <x-ui.button type="submit" size="sm" icon="upload" loading="uploadAttachment">{{ __('residents.documents.upload') }}</x-ui.button>
                        @error('attachment')<p class="w-full text-xs text-danger-700">{{ $message }}</p>@enderror
                    </form>
                @endcan
                @forelse ($this->attachments as $file)
                    <div class="flex items-center gap-2 px-5 py-2.5 text-sm" wire:key="att-{{ $file->id }}">
                        <a href="{{ route('files.show', $file) }}" target="_blank" class="min-w-0 flex-1 truncate text-brand-700 hover:underline">{{ $file->original_name }}</a>
                        @can('welfare.manage')
                            <x-ui.confirm action="deleteAttachment" :params="[$file->id]" button-variant="ghost" size="sm" icon="trash-2" :title="__('residents.documents.delete_title')" :message="__('residents.documents.delete_text')"><span class="sr-only">{{ __('common.actions.delete') }}</span></x-ui.confirm>
                        @endcan
                    </div>
                @empty
                    <x-ui.empty-state compact icon="paperclip" :title="__('accounting.no_attachments')" />
                @endforelse
            </x-ui.card>

            <x-ui.card :title="__('accounting.history')" :padded="false">
                <ul class="divide-y divide-line">
                    @foreach ($r->approvals->sortBy('id') as $step)
                        <li class="px-5 py-2.5 text-sm">
                            <p class="font-medium text-ink">{{ $S::tryFrom($step->to_status)?->label() }}</p>
                            <p class="text-xs text-ink-muted">{{ $step->actor?->name }} · {{ $step->acted_at->translatedFormat('d M Y, h:i A') }}</p>
                            @if ($step->comment)<p class="text-xs text-ink-muted">{{ $step->comment }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>

    <x-ui.modal wire:model="dialog" :title="$dialog ? __('welfare.dialogs.'.$dialog) : ''" max-width="lg">
        @if ($dialog === 'approve')
            <div class="space-y-4">
                <x-form.field :label="__('welfare.fields.approved_amount').' (₹)'" for="approvedAmount" required :hint="__('welfare.hints.approved_amount', ['amount' => money($r->requested_amount)])">
                    <x-form.input name="approvedAmount" type="number" step="0.01" min="1" wire:model="approvedAmount" class="tabular" />
                </x-form.field>
                <x-form.field :label="__('common.labels.notes')" for="comment">
                    <x-form.textarea name="comment" wire:model="comment" rows="2" />
                </x-form.field>
            </div>
        @elseif ($dialog === 'pay')
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.field :label="__('accounting.fields.account')" for="payment.financial_account_id" required>
                    <x-form.select name="payment.financial_account_id" wire:model="payment.financial_account_id" :options="$this->options['accounts']" :placeholder="__('common.labels.select')" />
                </x-form.field>
                <x-form.field :label="__('accounting.fields.fund')" for="payment.fund_id" required :hint="__('welfare.hints.fund')">
                    <x-form.select name="payment.fund_id" wire:model="payment.fund_id" :options="$this->options['funds']" :placeholder="__('common.labels.select')" />
                </x-form.field>
                <x-form.field :label="__('common.labels.category')" for="payment.expense_category_id" required>
                    <x-form.select name="payment.expense_category_id" wire:model="payment.expense_category_id" :options="$this->options['categories']" :placeholder="__('common.labels.select')" />
                </x-form.field>
                <x-form.field :label="__('common.labels.amount').' (₹)'" for="payment.amount" required>
                    <x-form.input name="payment.amount" type="number" step="0.01" min="0.01" wire:model="payment.amount" class="tabular" />
                </x-form.field>
                <x-form.field :label="__('common.labels.date')" for="payment.paid_on" required>
                    <x-form.input name="payment.paid_on" type="date" wire:model="payment.paid_on" max="{{ now()->toDateString() }}" />
                </x-form.field>
                <x-form.field :label="__('accounting.fields.payment_method')" for="payment.payment_method" required>
                    <x-form.select name="payment.payment_method" wire:model="payment.payment_method" :options="\App\Modules\Accounting\Enums\PaymentMethod::options()" />
                </x-form.field>
                <x-form.field :label="__('accounting.fields.reference_no')" for="payment.reference_no" class="sm:col-span-2">
                    <x-form.input name="payment.reference_no" wire:model="payment.reference_no" />
                </x-form.field>
            </div>
        @elseif ($dialog)
            <x-form.field :label="$dialog === 'reject' ? __('common.labels.reason') : __('common.labels.notes')" for="comment" :required="$dialog === 'reject'">
                <x-form.textarea name="comment" wire:model="comment" rows="3" />
            </x-form.field>
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('dialog', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            @if ($dialog)
                <x-ui.button :variant="$dialog === 'reject' ? 'danger' : 'primary'" wire:click="{{ $dialog }}" :loading="$dialog">{{ __('welfare.dialogs.'.$dialog) }}</x-ui.button>
            @endif
        </x-slot:footer>
    </x-ui.modal>
</div>
