<div>
    <x-ui.page-header :title="__('madrasa.promotions.title')" :subtitle="__('madrasa.promotions.subtitle')">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.students.index') }}" wire:navigate class="hover:text-ink">{{ __('madrasa.students.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <x-ui.card class="mb-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.field :label="__('madrasa.promotions.from')" for="fromDivision">
                <x-form.select name="fromDivision" wire:model.live="fromDivision" :options="$this->fromDivisions" :placeholder="__('common.labels.select')" />
            </x-form.field>
            <x-form.field :label="__('madrasa.promotions.to_year')" for="toYear" :hint="__('madrasa.promotions.to_year_hint')">
                <x-form.select name="toYear" wire:model.live="toYear" :options="$this->years" :placeholder="__('common.labels.select')" />
            </x-form.field>
        </div>
    </x-ui.card>

    @if ($fromDivision !== '')
        <x-ui.card :padded="false">
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th class="w-16">{{ __('madrasa.students.roll') }}</x-ui.th>
                    <x-ui.th>{{ __('residents.fields.full_name') }}</x-ui.th>
                    <x-ui.th>{{ __('madrasa.promotions.action') }}</x-ui.th>
                    <x-ui.th>{{ __('madrasa.promotions.target') }}</x-ui.th>
                </x-slot:head>
                @forelse ($this->enrollments as $e)
                    <tr wire:key="p-{{ $e->id }}">
                        <x-ui.td>{{ $e->roll_number }}</x-ui.td>
                        <x-ui.td class="font-medium">{{ $e->student->resident->full_name }}</x-ui.td>
                        <x-ui.td>
                            <select wire:model.live="rows.{{ $e->id }}.action" class="control w-auto" aria-label="{{ __('madrasa.promotions.action') }}">
                                @foreach (\App\Modules\Madrasa\Students\Services\StudentService::PROMOTION_ACTIONS as $a)
                                    <option value="{{ $a }}">{{ __('madrasa.promotions.actions.'.$a) }}</option>
                                @endforeach
                            </select>
                        </x-ui.td>
                        <x-ui.td>
                            @if (in_array($rows[$e->id]['action'] ?? '', ['promote', 'retain'], true))
                                <select wire:model="rows.{{ $e->id }}.target" class="control w-auto" aria-label="{{ __('madrasa.promotions.target') }}">
                                    <option value="">—</option>
                                    @foreach ($this->targets as $id => $label)
                                        <option value="{{ $id }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            @else
                                <span class="text-ink-subtle">—</span>
                            @endif
                        </x-ui.td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-ui.empty-state compact icon="graduation-cap" :title="__('madrasa.students.none_in_division')" /></td></tr>
                @endforelse
            </x-ui.table>
            @if ($this->enrollments->isNotEmpty())
                <div class="flex justify-end border-t border-line px-5 py-3">
                    <x-ui.confirm action="apply" tone="success" button-variant="primary" icon="check" :title="__('madrasa.promotions.confirm_title')" :message="__('madrasa.promotions.confirm_text')">{{ __('madrasa.promotions.apply') }}</x-ui.confirm>
                </div>
            @endif
        </x-ui.card>
    @endif
</div>
