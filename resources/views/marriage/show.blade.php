@php($m = $this->marriage)
<div>
    <x-ui.page-header :title="$m->application_no.' · '.$m->groom?->full_name.' & '.$m->bride?->full_name" :subtitle="$m->nikah_date ? __('marriages.fields.nikah_date').': '.$m->nikah_date->translatedFormat('d M Y') : null">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.marriages.index') }}" wire:navigate class="hover:text-ink">{{ __('marriages.title') }}</a> /
        </x-slot:breadcrumbs>
        <x-ui.button variant="secondary" icon="printer" :href="route('jamaat.marriages.pdf', [$m, 'application'])" target="_blank">{{ __('marriages.actions.print_application') }}</x-ui.button>
        @if ($m->status === \App\Modules\Marriage\Enums\MarriageStatus::Completed || $m->status === \App\Modules\Marriage\Enums\MarriageStatus::Archived && $m->record_no)
            <x-ui.button variant="secondary" icon="scroll-text" :href="route('jamaat.marriages.pdf', [$m, 'record'])" target="_blank">{{ __('marriages.actions.print_record') }}</x-ui.button>
        @endif
        @if ($this->editable)
            @can('marriage.manage')
                <x-ui.button variant="secondary" icon="pencil" :href="route('jamaat.marriages.edit', $m)" wire:navigate>{{ __('common.actions.edit') }}</x-ui.button>
            @endcan
        @endif
    </x-ui.page-header>

    @if ($m->status === \App\Modules\Marriage\Enums\MarriageStatus::Rejected)
        <x-ui.alert tone="danger" class="mb-6" :title="__('marriages.rejected_title')">{{ $m->rejection_reason }}</x-ui.alert>
    @endif

    @if ($this->actions !== [])
        <x-ui.card class="mb-6">
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-sm text-ink-muted">{{ __('common.labels.status') }}: <x-ui.badge :enum="$m->status" /></span>
                <span class="flex-1"></span>
                @foreach ($this->actions as $next)
                    <x-ui.button size="sm" :variant="in_array($next->value, ['rejected', 'archived', 'documents_required']) ? 'secondary' : 'primary'"
                        wire:click="moveTo('{{ $next->value }}')" loading="moveTo">{{ __('marriages.transitions.'.$next->value) }}</x-ui.button>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="grid gap-6 md:grid-cols-2">
                @foreach (['groom' => $m->groom, 'bride' => $m->bride] as $side => $party)
                    <x-ui.card :title="__('marriages.'.$side)">
                        @if ($party)
                            <dl>
                                <x-ui.description :label="__('marriages.fields.full_name')">
                                    {{ $party->full_name }}@if ($party->full_name_local) · {{ $party->full_name_local }}@endif
                                    @if ($party->resident)
                                        <a href="{{ route('jamaat.residents.show', $party->resident) }}" wire:navigate class="ml-1 font-mono text-xs text-brand-700 hover:underline">{{ $party->resident->code }}</a>
                                    @endif
                                </x-ui.description>
                                <x-ui.description :label="__('marriages.fields.date_of_birth')">{{ $party->date_of_birth?->translatedFormat('d M Y') ?? '—' }}@if ($party->date_of_birth) ({{ __('residents.age_years', ['age' => $party->date_of_birth->age]) }})@endif</x-ui.description>
                                <x-ui.description :label="__('marriages.fields.father_name')">{{ $party->father_name ?? '—' }}</x-ui.description>
                                @if ($party->mother_name)<x-ui.description :label="__('marriages.fields.mother_name')">{{ $party->mother_name }}</x-ui.description>@endif
                                <x-ui.description :label="__('marriages.fields.address')">{{ $party->address ?? '—' }}</x-ui.description>
                                @if ($party->mobile)<x-ui.description :label="__('marriages.fields.mobile')">{{ $party->mobile }}</x-ui.description>@endif
                                @if ($party->mahallu_name)<x-ui.description :label="__('marriages.fields.mahallu_name')">{{ $party->mahallu_name }}</x-ui.description>@endif
                                <x-ui.description :label="__('marriages.fields.previous_marital_status')">{{ $party->previous_marital_status->label() }}</x-ui.description>
                                @if ($party->guardian_name)
                                    <x-ui.description :label="__('marriages.fields.guardian_name')">{{ $party->guardian_name }}@if ($party->guardian_relation) ({{ $party->guardian_relation }})@endif @if ($party->guardian_mobile) · {{ $party->guardian_mobile }}@endif</x-ui.description>
                                @endif
                            </dl>
                        @endif
                    </x-ui.card>
                @endforeach
            </div>

            <x-ui.card :title="__('marriages.sections.nikah')">
                <dl class="grid gap-x-6 sm:grid-cols-2">
                    <x-ui.description :label="__('marriages.fields.nikah_date')">{{ $m->nikah_date?->translatedFormat('d M Y') ?? '—' }} {{ $m->nikah_time ? substr($m->nikah_time, 0, 5) : '' }}</x-ui.description>
                    <x-ui.description :label="__('marriages.fields.venue')">{{ $m->venue ?? '—' }}@if ($m->venue_mahallu) · {{ $m->venue_mahallu }}@endif</x-ui.description>
                    <x-ui.description :label="__('marriages.fields.mahr')">{{ $m->mahr_description ?? '' }}@if ($m->mahr_amount) {{ money($m->mahr_amount) }}@endif @if (! $m->mahr_description && ! $m->mahr_amount)—@endif</x-ui.description>
                    <x-ui.description :label="__('marriages.fields.officiant_name')">{{ $m->officiant_name ?? '—' }}</x-ui.description>
                    @if ($m->record_no)<x-ui.description :label="__('marriages.fields.record_no')"><span class="font-mono">{{ $m->record_no }}</span></x-ui.description>@endif
                    @if ($m->approver)<x-ui.description :label="__('accounting.fields.approved_by')">{{ $m->approver->name }} · {{ $m->approved_at?->translatedFormat('d M Y') }}</x-ui.description>@endif
                    @if ($m->internal_notes)<x-ui.description :label="__('marriages.fields.internal_notes')" class="sm:col-span-2">{{ $m->internal_notes }}</x-ui.description>@endif
                </dl>
            </x-ui.card>

            <x-ui.card :title="__('marriages.sections.witnesses')" :padded="false">
                <x-ui.table>
                    <x-slot:head>
                        <x-ui.th>{{ __('marriages.fields.full_name') }}</x-ui.th>
                        <x-ui.th>{{ __('marriages.fields.father_name') }}</x-ui.th>
                        <x-ui.th class="hidden md:table-cell">{{ __('marriages.fields.address') }}</x-ui.th>
                    </x-slot:head>
                    @forelse ($m->witnesses->sortBy('sort_order') as $w)
                        <tr><x-ui.td>{{ $w->full_name }}</x-ui.td><x-ui.td>{{ $w->father_name }}</x-ui.td><x-ui.td class="hidden md:table-cell">{{ $w->address }}</x-ui.td></tr>
                    @empty
                        <tr><td colspan="3"><x-ui.empty-state compact icon="users" :title="__('marriages.no_witnesses')" /></td></tr>
                    @endforelse
                </x-ui.table>
            </x-ui.card>

            <x-ui.card :title="__('marriages.sections.documents')" :padded="false">
                @if ($this->editable)
                    @can('marriage.manage')
                        <form wire:submit="uploadDocument" class="flex flex-wrap items-center gap-2 border-b border-line px-5 py-3">
                            <select wire:model="documentSide" class="control w-auto" aria-label="{{ __('marriages.documents.side') }}">
                                <option value="groom">{{ __('marriages.groom') }}</option>
                                <option value="bride">{{ __('marriages.bride') }}</option>
                                <option value="general">{{ __('enums.marriage_side.general') }}</option>
                            </select>
                            <select wire:model="documentType" class="control w-auto" aria-label="{{ __('marriages.documents.type') }}">
                                @foreach (\App\Modules\Marriage\Livewire\Show::DOCUMENT_TYPES as $type)
                                    <option value="{{ $type }}">{{ __('marriages.documents.types.'.$type) }}</option>
                                @endforeach
                            </select>
                            <input type="file" wire:model="document" accept=".pdf,image/*" class="min-w-0 flex-1 text-xs text-ink-muted file:mr-2 file:rounded-md file:border-0 file:bg-surface-warm file:px-2 file:py-1.5 file:text-xs">
                            <x-ui.button type="submit" size="sm" icon="upload" loading="uploadDocument">{{ __('residents.documents.upload') }}</x-ui.button>
                            @error('document')<p class="w-full text-xs text-danger-700">{{ $message }}</p>@enderror
                        </form>
                    @endcan
                @endif
                <x-ui.table>
                    <x-slot:head>
                        <x-ui.th>{{ __('marriages.documents.type') }}</x-ui.th>
                        <x-ui.th>{{ __('marriages.documents.side') }}</x-ui.th>
                        <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                        <x-ui.th align="right"></x-ui.th>
                    </x-slot:head>
                    @forelse ($m->documents as $doc)
                        <tr wire:key="doc-{{ $doc->id }}">
                            <x-ui.td>
                                <a href="{{ route('files.show', $doc->file) }}" target="_blank" class="text-brand-700 hover:underline">{{ __('marriages.documents.types.'.$doc->document_type) }}</a>
                                @if ($doc->remarks)<p class="text-xs text-ink-muted">{{ $doc->remarks }}</p>@endif
                            </x-ui.td>
                            <x-ui.td>{{ $doc->side?->label() }}</x-ui.td>
                            <x-ui.td><x-ui.badge :enum="$doc->verification_status" /></x-ui.td>
                            <x-ui.td align="right" class="whitespace-nowrap">
                                @if ($this->editable && $doc->verification_status === \App\Modules\Marriage\Enums\VerificationStatus::Pending)
                                    @can('marriage.verify')
                                        <x-ui.button size="sm" variant="ghost" icon="check" wire:click="verifyDocument({{ $doc->id }})">{{ __('marriages.documents.verify') }}</x-ui.button>
                                        <x-ui.button size="sm" variant="ghost" icon="x" wire:click="$set('rejectingDocument', {{ $doc->id }})">{{ __('common.actions.reject') }}</x-ui.button>
                                    @endcan
                                @endif
                            </x-ui.td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-ui.empty-state compact icon="file-text" :title="__('marriages.documents.empty')" /></td></tr>
                    @endforelse
                </x-ui.table>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card :title="__('accounting.history')" :padded="false">
                <ul class="divide-y divide-line">
                    <li class="px-5 py-2.5 text-sm">
                        <p class="font-medium text-ink">{{ __('marriages.created') }}</p>
                        <p class="text-xs text-ink-muted">{{ $m->created_at->translatedFormat('d M Y, h:i A') }}</p>
                    </li>
                    @foreach ($m->approvals->sortBy('id') as $step)
                        <li class="px-5 py-2.5 text-sm">
                            <p class="font-medium text-ink">{{ \App\Modules\Marriage\Enums\MarriageStatus::tryFrom($step->to_status)?->label() }}</p>
                            <p class="text-xs text-ink-muted">{{ $step->actor?->name }} · {{ $step->acted_at->translatedFormat('d M Y, h:i A') }}</p>
                            @if ($step->comment)<p class="text-xs text-ink-muted">{{ $step->comment }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
            <x-ui.alert tone="info">{{ __('marriages.disclaimer') }}</x-ui.alert>
        </div>
    </div>

    <x-ui.modal wire:model="pendingStatus" :title="$pendingStatus ? __('marriages.transitions.'.$pendingStatus) : ''">
        <x-form.field :label="__('common.labels.reason')" for="comment" required>
            <x-form.textarea name="comment" wire:model="comment" rows="3" />
        </x-form.field>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('pendingStatus', null)">{{ __('common.actions.cancel') }}</x-ui.button>
            @if ($pendingStatus)
                <x-ui.button variant="danger" wire:click="moveTo('{{ $pendingStatus }}')" loading="moveTo">{{ __('marriages.transitions.'.$pendingStatus) }}</x-ui.button>
            @endif
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal wire:model="rejectingDocument" :title="__('marriages.documents.reject_title')">
        <x-form.field :label="__('common.labels.reason')" for="documentRemarks" required>
            <x-form.textarea name="documentRemarks" wire:model="documentRemarks" rows="2" />
        </x-form.field>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('rejectingDocument', null)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button variant="danger" wire:click="rejectDocument" loading="rejectDocument">{{ __('common.actions.reject') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
