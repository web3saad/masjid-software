@php $r = $this->resident; @endphp
<div class="min-w-0 overflow-x-clip">
    <x-ui.page-header :title="$r->displayName()" :subtitle="$r->code.($r->full_name_local && app()->getLocale() === 'en' ? ' · '.$r->full_name_local : '')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.residents.index') }}" wire:navigate class="hover:text-ink">{{ __('residents.title') }}</a> /
        </x-slot:breadcrumbs>
        @if ($r->status !== \App\Modules\Community\Enums\ResidentStatus::Deceased)
            @can('residents.transfer')
                <x-ui.button variant="secondary" icon="arrow-right-left" wire:click="$set('showTransfer', true)" class="max-sm:hidden">{{ __('residents.actions.transfer') }}</x-ui.button>
            @endcan
            @can('residents.status')
                <x-ui.button variant="secondary" icon="activity" wire:click="$set('showStatus', true)" class="max-sm:hidden">{{ __('residents.actions.change_status') }}</x-ui.button>
            @endcan
        @endif
        @can('residents.manage')
            <x-ui.button variant="secondary" icon="pencil" :href="route('jamaat.residents.edit', $r)" wire:navigate>{{ __('common.actions.edit') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    @if ($r->status !== \App\Modules\Community\Enums\ResidentStatus::Deceased)
        <x-ui.card :padded="false" class="mb-4 sm:hidden">
            <ul class="divide-y divide-line">
                @can('residents.transfer')<li><button type="button" wire:click="$set('showTransfer', true)" class="flex min-h-12 w-full items-center gap-3 px-4 py-3 text-left"><x-ui.icon name="arrow-right-left" class="size-5 text-brand-700" /><span class="flex-1">{{ __('residents.actions.transfer') }}</span><x-ui.icon name="chevron-right" class="size-4 text-ink-subtle" /></button></li>@endcan
                @can('residents.status')<li><button type="button" wire:click="$set('showStatus', true)" class="flex min-h-12 w-full items-center gap-3 px-4 py-3 text-left"><x-ui.icon name="activity" class="size-5 text-brand-700" /><span class="flex-1">{{ __('residents.actions.change_status') }}</span><x-ui.icon name="chevron-right" class="size-4 text-ink-subtle" /></button></li>@endcan
            </ul>
        </x-ui.card>
    @endif

    <div class="grid gap-4 lg:grid-cols-3 lg:gap-6">
        <div class="min-w-0 space-y-4 lg:col-span-2 lg:space-y-6">
            <x-ui.card>
                {{-- Phones: short and simple. Empty fields are left out; the rest sits under "More details". --}}
                @php
                    $primary = array_filter([
                        __('residents.fields.mobile') => collect([$r->mobile, $r->alt_mobile])->filter()->implode(', '),
                        __('residents.fields.gender') => $r->gender->label(),
                        __('residents.fields.date_of_birth') => $r->date_of_birth ? $r->date_of_birth->translatedFormat('d M Y').($r->age() !== null ? ' ('.__('residents.age_years', ['age' => $r->age()]).')' : '') : null,
                        __('residents.fields.occupation') => $r->occupation,
                        __('residents.fields.residence') => $r->residence?->label(),
                    ]);
                    $secondary = array_filter([
                        __('residents.fields.father_name') => $r->father_name,
                        __('residents.fields.mother_name') => $r->mother_name,
                        __('residents.fields.spouse_name') => $r->spouse_name,
                        __('residents.fields.marital_status') => $r->marital_status?->label(),
                        __('residents.fields.email') => $r->email,
                        __('residents.fields.education') => $r->education,
                        __('residents.fields.registration_date') => $r->registration_date->translatedFormat('d M Y'),
                    ]);
                @endphp
                <div class="sm:hidden" x-data="{ more: false }">
                    <div class="mb-3 flex items-center gap-3">
                        @if ($r->photo)
                            <img src="{{ route('files.show', $r->photo) }}" alt="" class="size-14 rounded-full border border-line object-cover">
                        @else
                            <div class="grid size-14 shrink-0 place-items-center rounded-full bg-surface-warm text-xl font-semibold text-ink-subtle">{{ mb_strtoupper(mb_substr($r->full_name, 0, 1)) }}</div>
                        @endif
                        <div class="min-w-0">
                            <x-ui.badge :enum="$r->status" />
                            @if ($r->status_changed_on)<p class="mt-1 text-xs text-ink-muted">{{ $r->status_changed_on->translatedFormat('d M Y') }}</p>@endif
                        </div>
                    </div>
                    <dl class="divide-y divide-line">
                        @foreach ($primary as $label => $value)
                            <div class="flex justify-between gap-4 py-2 text-sm"><dt class="text-ink-muted">{{ $label }}</dt><dd class="text-right text-ink">{{ $value }}</dd></div>
                        @endforeach
                        <template x-if="more">
                            <div class="divide-y divide-line">
                                @foreach ($secondary as $label => $value)
                                    <div class="flex justify-between gap-4 py-2 text-sm"><dt class="text-ink-muted">{{ $label }}</dt><dd class="text-right text-ink">{{ $value }}</dd></div>
                                @endforeach
                            </div>
                        </template>
                    </dl>
                    @if ($secondary)
                        <button type="button" class="mt-2 text-sm font-medium text-brand-700" x-on:click="more = ! more" x-text="more ? '{{ __('common.actions.show_less') }}' : '{{ __('common.actions.show_more') }}'"></button>
                    @endif
                </div>
                <div class="flex-col gap-5 max-sm:hidden sm:flex sm:flex-row">
                    <div class="shrink-0">
                        @if ($r->photo)
                            <img src="{{ route('files.show', $r->photo) }}" alt="" class="size-28 rounded-lg border border-line object-cover">
                        @else
                            <div class="grid size-28 place-items-center rounded-lg bg-surface-warm text-3xl font-semibold text-ink-subtle">{{ mb_strtoupper(mb_substr($r->full_name, 0, 1)) }}</div>
                        @endif
                    </div>
                    <dl class="grid flex-1 gap-x-6 sm:grid-cols-2">
                        <x-ui.description :label="__('common.labels.status')"><x-ui.badge :enum="$r->status" /> @if ($r->status_changed_on)<span class="ml-1 text-xs text-ink-muted">{{ $r->status_changed_on->translatedFormat('d M Y') }}</span>@endif</x-ui.description>
                        <x-ui.description :label="__('residents.fields.gender')">{{ $r->gender->label() }}</x-ui.description>
                        <x-ui.description :label="__('residents.fields.date_of_birth')">
                            {{ $r->date_of_birth?->translatedFormat('d M Y') ?? '—' }}
                            @if ($r->age() !== null)<span class="text-xs text-ink-muted">({{ __('residents.age_years', ['age' => $r->age()]) }}{{ $r->dob_is_approximate ? ', '.__('residents.approx') : '' }})</span>@endif
                        </x-ui.description>
                        <x-ui.description :label="__('residents.fields.marital_status')">{{ $r->marital_status?->label() ?? '—' }}</x-ui.description>
                        <x-ui.description :label="__('residents.fields.father_name')">{{ $r->father_name ?? '—' }}</x-ui.description>
                        <x-ui.description :label="__('residents.fields.mother_name')">{{ $r->mother_name ?? '—' }}</x-ui.description>
                        <x-ui.description :label="__('residents.fields.spouse_name')">{{ $r->spouse_name ?? '—' }}</x-ui.description>
                        <x-ui.description :label="__('residents.fields.mobile')">{{ collect([$r->mobile, $r->alt_mobile])->filter()->implode(', ') ?: '—' }}</x-ui.description>
                        <x-ui.description :label="__('residents.fields.email')">{{ $r->email ?? '—' }}</x-ui.description>
                        <x-ui.description :label="__('residents.fields.occupation')">{{ $r->occupation ?? '—' }}</x-ui.description>
                        <x-ui.description :label="__('residents.fields.residence')">{{ $r->residence?->label() ?? '—' }}</x-ui.description>
                        <x-ui.description :label="__('residents.fields.education')">{{ $r->education ?? '—' }}</x-ui.description>
                        <x-ui.description :label="__('residents.fields.registration_date')">{{ $r->registration_date->translatedFormat('d M Y') }}</x-ui.description>
                    </dl>
                </div>
                @if ($r->notes)
                    <p class="mt-4 border-t border-line pt-3 text-sm text-ink-muted">{{ $r->notes }}</p>
                @endif
            </x-ui.card>

            <x-ui.card :title="__('residents.sections.history')" :padded="false">
                @if ($this->history->isEmpty())
                    <x-ui.empty-state compact icon="history" :title="__('residents.no_history')" />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($this->history as $entry)
                            <li class="flex items-start gap-3 px-5 py-3">
                                <x-ui.badge :enum="$entry->event" class="mt-0.5" />
                                <div class="min-w-0 flex-1 text-sm">
                                    @if ($entry->fromHousehold || $entry->toHousehold)
                                        <p>{{ $entry->fromHousehold?->code ?? '—' }} → {{ $entry->toHousehold?->code ?? '—' }}</p>
                                    @endif
                                    @if ($entry->from_status || $entry->to_status)
                                        <p>{{ $entry->from_status ? __('enums.resident_status.'.$entry->from_status) : '—' }} → {{ $entry->to_status ? __('enums.resident_status.'.$entry->to_status) : '—' }}</p>
                                    @endif
                                    @if ($entry->reason)<p class="text-ink-muted">{{ $entry->reason }}</p>@endif
                                    <p class="text-xs text-ink-subtle">{{ $entry->effective_date->translatedFormat('d M Y') }} · {{ $entry->creator?->name ?? __('audit.system') }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            @can('residents.documents')
                <x-ui.card :title="__('residents.sections.documents')" :padded="false">
                    <form wire:submit="uploadDocument" class="flex flex-wrap items-end gap-3 border-b border-line px-5 py-3">
                        <select wire:model="documentType" class="control w-auto" aria-label="{{ __('residents.documents.type') }}">
                            @foreach (\App\Modules\Community\Livewire\Residents\Show::DOCUMENT_TYPES as $type)
                                <option value="{{ $type }}">{{ __('residents.documents.types.'.$type) }}</option>
                            @endforeach
                        </select>
                        <input type="file" wire:model="document" accept=".pdf,image/*" class="text-xs text-ink-muted file:mr-3 file:rounded-md file:border-0 file:bg-surface-warm file:px-3 file:py-2 file:text-sm">
                        <x-ui.button type="submit" size="sm" icon="upload" loading="uploadDocument">{{ __('residents.documents.upload') }}</x-ui.button>
                        @error('document')<p class="w-full text-xs text-danger-700">{{ $message }}</p>@enderror
                    </form>
                    @if ($this->documents->isEmpty())
                        <x-ui.empty-state compact icon="file" :title="__('residents.documents.empty')" />
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($this->documents as $file)
                                <li class="flex items-center gap-3 px-5 py-3" wire:key="doc-{{ $file->id }}">
                                    <x-ui.icon :name="$file->isImage() ? 'image' : 'file-text'" class="size-4 text-ink-subtle" />
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('files.show', $file) }}" target="_blank" class="block truncate font-medium text-ink hover:text-brand-700">{{ $file->original_name }}</a>
                                        <p class="text-xs text-ink-muted">{{ __('residents.documents.types.'.$file->document_type) }} · {{ $file->created_at->translatedFormat('d M Y') }} · {{ $file->uploader?->name }}</p>
                                    </div>
                                    <x-ui.button size="sm" variant="ghost" icon="download" :href="route('files.download', $file)">{{ __('common.actions.download') }}</x-ui.button>
                                    <x-ui.confirm action="deleteDocument" :params="[$file->id]" button-variant="danger-ghost" size="sm" icon="trash-2" :title="__('residents.documents.delete_title')" :message="__('residents.documents.delete_text')">{{ __('common.actions.delete') }}</x-ui.confirm>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endcan
        </div>

        <div class="min-w-0 space-y-4 lg:space-y-6">
            <x-ui.card :title="__('residents.sections.household')">
                @if ($r->household)
                    <a href="{{ route('jamaat.households.show', $r->household) }}" wire:navigate class="font-mono font-semibold text-brand-700 hover:underline">{{ $r->household->code }}</a>
                    <p class="mt-1 text-sm text-ink">{{ $r->household->head?->displayName() }}</p>
                    <p class="text-xs text-ink-muted">{{ collect([$r->household->house_name, $r->household->address_line, $r->household->area?->name])->filter()->implode(', ') }}</p>
                    <p class="mt-2 text-xs text-ink-muted">{{ __('residents.fields.relation_to_head') }}: <span class="text-ink">{{ $r->relation_to_head?->label() ?? '—' }}</span></p>
                @else
                    <x-ui.badge>{{ __('residents.non_member') }}</x-ui.badge>
                    @if ($r->address)<p class="mt-2 text-sm text-ink-muted">{{ $r->address }}</p>@endif
                @endif
            </x-ui.card>

            @if ($r->student || $r->teacher || $r->deathRecord || $r->birthRecord)
                <x-ui.card :title="__('residents.sections.linked_records')">
                    <ul class="space-y-2 text-sm">
                        @if ($r->student)
                            <li>@if (Route::has('madrasa.students.show'))<a href="{{ route('madrasa.students.show', $r->student) }}" wire:navigate class="text-brand-700 hover:underline">{{ __('residents.linked.student', ['code' => $r->student->code]) }}</a>@else {{ __('residents.linked.student', ['code' => $r->student->code]) }} @endif</li>
                        @endif
                        @if ($r->teacher)
                            <li>@if (Route::has('madrasa.teachers.show'))<a href="{{ route('madrasa.teachers.show', $r->teacher) }}" wire:navigate class="text-brand-700 hover:underline">{{ __('residents.linked.teacher', ['code' => $r->teacher->code]) }}</a>@else {{ __('residents.linked.teacher', ['code' => $r->teacher->code]) }} @endif</li>
                        @endif
                        @if ($r->birthRecord)
                            <li>@if (Route::has('jamaat.births.show'))<a href="{{ route('jamaat.births.show', $r->birthRecord) }}" wire:navigate class="text-brand-700 hover:underline">{{ __('residents.linked.birth', ['no' => $r->birthRecord->registration_no]) }}</a>@else {{ __('residents.linked.birth', ['no' => $r->birthRecord->registration_no]) }} @endif</li>
                        @endif
                        @if ($r->deathRecord)
                            <li>@if (Route::has('jamaat.deaths.show'))<a href="{{ route('jamaat.deaths.show', $r->deathRecord) }}" wire:navigate class="text-brand-700 hover:underline">{{ __('residents.linked.death', ['no' => $r->deathRecord->registration_no]) }}</a>@else {{ __('residents.linked.death', ['no' => $r->deathRecord->registration_no]) }} @endif</li>
                        @endif
                    </ul>
                </x-ui.card>
            @endif
        </div>
    </div>

    <x-ui.modal wire:model="showTransfer" :title="__('residents.actions.transfer')" max-width="lg">
        <div class="space-y-4">
            <x-form.field :label="__('residents.transfer.to_household')" for="transferHouseholdId" required>
                <x-form.lookup name="transferHouseholdId" method="lookupHouseholds" />
            </x-form.field>
            <x-form.field :label="__('residents.fields.relation_to_head')" for="transferRelation">
                <x-form.select name="transferRelation" wire:model="transferRelation" :options="\App\Modules\Community\Enums\RelationToHead::options()" :placeholder="'—'" />
            </x-form.field>
            <x-form.field :label="__('residents.transfer.effective_date')" for="transferDate" required>
                <x-form.input name="transferDate" type="date" wire:model="transferDate" />
            </x-form.field>
            <x-form.field :label="__('common.labels.reason')" for="transferReason">
                <x-form.textarea name="transferReason" wire:model="transferReason" rows="2" />
            </x-form.field>
            @if ($r->household && $r->household->head_resident_id === $r->id)
                <x-ui.alert tone="warning">{{ __('residents.transfer.head_warning') }}</x-ui.alert>
            @endif
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('showTransfer', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="transfer" loading="transfer">{{ __('residents.actions.transfer') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal wire:model="showStatus" :title="__('residents.actions.change_status')">
        <div class="space-y-4">
            <x-form.field :label="__('common.labels.status')" for="newStatus" required>
                <x-form.select name="newStatus" wire:model="newStatus" :placeholder="__('common.labels.select')"
                    :options="collect(\App\Modules\Community\Enums\ResidentStatus::options())->except('deceased')->all()" />
            </x-form.field>
            <x-form.field :label="__('residents.transfer.effective_date')" for="statusDate" required>
                <x-form.input name="statusDate" type="date" wire:model="statusDate" />
            </x-form.field>
            <x-form.field :label="__('common.labels.reason')" for="statusReason">
                <x-form.textarea name="statusReason" wire:model="statusReason" rows="2" />
            </x-form.field>
            <p class="text-xs text-ink-muted">{{ __('residents.hints.deceased') }}</p>
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('showStatus', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="changeStatus" loading="changeStatus">{{ __('common.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
