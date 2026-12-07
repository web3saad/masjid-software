@php($s = $this->student)
@php($r = $s->resident)
<div>
    <x-ui.page-header :title="$r->full_name" :subtitle="$s->code.' · '.$s->admission_no.($this->current ? ' · '.$this->current->division->label() : '')">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.students.index') }}" wire:navigate class="hover:text-ink">{{ __('madrasa.students.title') }}</a> /
        </x-slot:breadcrumbs>
        @if ($canManage)
            <x-ui.button variant="secondary" icon="pencil" :href="route('madrasa.students.edit', $s)" wire:navigate>{{ __('common.actions.edit') }}</x-ui.button>
            @if ($this->current)
                <x-ui.button variant="secondary" icon="arrow-left-right" wire:click="open('division')">{{ __('madrasa.students.change_division') }}</x-ui.button>
            @endif
            @if ($s->status === \App\Modules\Madrasa\Students\Enums\StudentStatus::Active)
                <x-ui.button variant="secondary" icon="log-out" wire:click="open('leave')">{{ __('madrasa.students.leave') }}</x-ui.button>
            @endif
        @endif
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('common.labels.details')">
            <dl class="grid gap-x-6">
                <x-ui.description :label="__('common.labels.status')"><x-ui.badge :enum="$s->status" /></x-ui.description>
                <x-ui.description :label="__('residents.fields.gender')">{{ $r->gender?->label() }}</x-ui.description>
                <x-ui.description :label="__('residents.fields.date_of_birth')">{{ $r->date_of_birth?->translatedFormat('d M Y') ?? '—' }}</x-ui.description>
                <x-ui.description :label="__('residents.fields.father_name')">{{ $r->father_name ?: '—' }}</x-ui.description>
                <x-ui.description :label="__('madrasa.students.admission_date')">{{ $s->admission_date->translatedFormat('d M Y') }}</x-ui.description>
                <x-ui.description :label="__('madrasa.students.guardian')">
                    {{ $s->guardian?->full_name ?? $s->guardian_name ?? '—' }}
                    @if ($s->guardian_relation)<span class="text-xs text-ink-muted">({{ $s->guardian_relation }})</span>@endif
                    @if ($s->guardian_mobile)<p class="text-xs text-ink-muted">{{ $s->guardian_mobile }}</p>@endif
                </x-ui.description>
                @if ($canManage)
                    <x-ui.description :label="__('madrasa.person.resident')">
                        @can('residents.view')
                            <a href="{{ route('jamaat.residents.show', $r) }}" wire:navigate class="text-brand-700 hover:underline">{{ $r->code }}</a>
                        @else
                            {{ $r->code }}
                        @endcan
                        @if ($r->household)<span class="text-xs text-ink-muted">· {{ $r->household->code }}</span>@endif
                    </x-ui.description>
                    @if ($s->previous_institution)
                        <x-ui.description :label="__('madrasa.students.previous_institution')">{{ $s->previous_institution }}</x-ui.description>
                    @endif
                    @if ($s->left_on)
                        <x-ui.description :label="__('madrasa.students.left_on')">{{ $s->left_on->translatedFormat('d M Y') }} {{ $s->leaving_reason ? '· '.$s->leaving_reason : '' }}</x-ui.description>
                    @endif
                    @if ($s->notes)
                        <x-ui.description :label="__('common.labels.notes')"><span class="whitespace-pre-line">{{ $s->notes }}</span></x-ui.description>
                    @endif
                @endif
            </dl>
        </x-ui.card>

        <x-ui.card :title="__('madrasa.students.history')" :padded="false" class="lg:col-span-2">
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>{{ __('madrasa.years.title') }}</x-ui.th>
                    <x-ui.th>{{ __('madrasa.classes.division') }}</x-ui.th>
                    <x-ui.th>{{ __('madrasa.students.roll') }}</x-ui.th>
                    <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                </x-slot:head>
                @forelse ($s->enrollments as $e)
                    <tr wire:key="en-{{ $e->id }}">
                        <x-ui.td>{{ $e->academicYear->name }}</x-ui.td>
                        <x-ui.td>
                            @can('academics.manage')
                                <a href="{{ route('madrasa.classes.show', $e->division) }}" wire:navigate class="text-brand-700 hover:underline">{{ $e->division->label() }}</a>
                            @else
                                {{ $e->division->label() }}
                            @endcan
                        </x-ui.td>
                        <x-ui.td>{{ $e->roll_number }}</x-ui.td>
                        <x-ui.td><x-ui.badge :enum="$e->status" /></x-ui.td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-ui.empty-state compact icon="school" :title="__('madrasa.students.not_enrolled')" /></td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>
    </div>

    @if ($canManage)
        <x-ui.modal wire:model="dialog" :title="$dialog === 'leave' ? __('madrasa.students.leave') : __('madrasa.students.change_division')">
            @if ($dialog === 'division')
                <x-form.field :label="__('madrasa.classes.division')" for="division_id" required>
                    <x-form.select name="division_id" wire:model="division_id" :options="$this->divisionOptions" />
                </x-form.field>
            @elseif ($dialog === 'leave')
                <div class="space-y-4">
                    <x-form.field :label="__('common.labels.status')" for="leave_status" required>
                        <x-form.select name="leave_status" wire:model="leave_status" :options="[
                            'transferred' => \App\Modules\Madrasa\Students\Enums\StudentStatus::Transferred->label(),
                            'inactive' => \App\Modules\Madrasa\Students\Enums\StudentStatus::Inactive->label(),
                            'graduated' => \App\Modules\Madrasa\Students\Enums\StudentStatus::Graduated->label(),
                        ]" />
                    </x-form.field>
                    <x-form.field :label="__('madrasa.students.left_on')" for="left_on" required>
                        <x-form.input name="left_on" type="date" wire:model="left_on" />
                    </x-form.field>
                    <x-form.field :label="__('common.labels.reason')" for="reason">
                        <x-form.input name="reason" wire:model="reason" />
                    </x-form.field>
                </div>
            @endif
            <x-slot:footer>
                <x-ui.button variant="secondary" wire:click="$set('dialog', false)">{{ __('common.actions.cancel') }}</x-ui.button>
                @if ($dialog)
                    <x-ui.button :variant="$dialog === 'leave' ? 'danger' : 'primary'" wire:click="{{ $dialog }}" :loading="$dialog">{{ __('common.actions.save') }}</x-ui.button>
                @endif
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
