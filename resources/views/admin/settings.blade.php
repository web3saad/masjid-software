<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="__('settings.title')" :subtitle="__('settings.subtitle')" />

    <x-ui.tabs :tabs="['organisation' => __('settings.tabs.organisation'), 'accounting' => __('settings.tabs.accounting'), 'madrasa' => __('settings.tabs.madrasa')]" :active="$tab" />

    <form wire:submit="save" class="space-y-6" novalidate>
        <div @class(['hidden' => $tab !== 'organisation'])>
            <x-ui.card>
                <div class="grid gap-5 sm:grid-cols-3">
                    @foreach (['en' => 'English', 'kn' => 'ಕನ್ನಡ', 'ml' => 'മലയാളം'] as $code => $lang)
                        <x-form.field :label="__('settings.fields.jamaat_name').' ('.$lang.')'" for="jamaatName.{{ $code }}" :required="$code === 'en'">
                            <x-form.input name="jamaatName.{{ $code }}" wire:model="jamaatName.{{ $code }}" />
                        </x-form.field>
                    @endforeach
                    @foreach (['en' => 'English', 'kn' => 'ಕನ್ನಡ', 'ml' => 'മലയാളം'] as $code => $lang)
                        <x-form.field :label="__('settings.fields.madrasa_name').' ('.$lang.')'" for="madrasaName.{{ $code }}" :required="$code === 'en'">
                            <x-form.input name="madrasaName.{{ $code }}" wire:model="madrasaName.{{ $code }}" />
                        </x-form.field>
                    @endforeach
                    <x-form.field :label="__('settings.fields.address')" for="address" class="sm:col-span-2">
                        <x-form.input name="address" wire:model="address" />
                    </x-form.field>
                    <x-form.field :label="__('common.labels.phone')" for="phone">
                        <x-form.input name="phone" wire:model="phone" />
                    </x-form.field>
                </div>
                <p class="mt-3 text-xs text-ink-muted">{{ __('settings.hints.organisation') }}</p>
            </x-ui.card>
        </div>

        <div @class(['hidden' => $tab !== 'accounting'])>
            <x-ui.card>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.field :label="__('settings.fields.fy_start_month')" for="fyStartMonth" required :hint="__('settings.hints.fy_start_month')">
                        <x-form.select name="fyStartMonth" wire:model="fyStartMonth" :options="collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => \Carbon\Carbon::create(2000, $m, 1)->translatedFormat('F')])->all()" />
                    </x-form.field>
                    <div class="sm:col-span-2">
                        <x-form.checkbox name="allowSelfApproval" wire:model="allowSelfApproval" :label="__('settings.fields.allow_self_approval')" />
                        <p class="mt-1 text-xs text-ink-muted">{{ __('settings.hints.allow_self_approval') }}</p>
                    </div>
                </div>
            </x-ui.card>
        </div>

        <div @class(['hidden' => $tab !== 'madrasa'])>
            <x-ui.card>
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-form.field :label="__('settings.fields.attendance_edit_days')" for="attendanceEditDays" required :hint="__('settings.hints.attendance_edit_days')">
                        <x-form.input name="attendanceEditDays" type="number" min="0" max="30" wire:model="attendanceEditDays" />
                    </x-form.field>
                    <x-form.field :label="__('settings.fields.sessions_per_day')" for="sessionsPerDay" required>
                        <x-form.select name="sessionsPerDay" wire:model="sessionsPerDay" :options="[1 => '1', 2 => '2', 3 => '3']" />
                    </x-form.field>
                    <x-form.field :label="__('settings.fields.low_attendance_threshold')" for="lowAttendanceThreshold" required>
                        <x-form.input name="lowAttendanceThreshold" type="number" min="1" max="100" wire:model="lowAttendanceThreshold" />
                    </x-form.field>
                </div>
            </x-ui.card>
        </div>

        <div class="flex justify-end">
            <x-ui.button type="submit" loading="save">{{ __('common.actions.save') }}</x-ui.button>
        </div>
    </form>
</div>
