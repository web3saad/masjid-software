@php($t = $this->teacher)
<div>
    <x-ui.page-header :title="$t->resident->full_name" :subtitle="$t->code.($t->qualification ? ' · '.$t->qualification : '')">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.teachers.index') }}" wire:navigate class="hover:text-ink">{{ __('madrasa.teachers.title') }}</a> /
        </x-slot:breadcrumbs>
        <x-ui.button variant="secondary" icon="pencil" :href="route('madrasa.teachers.edit', $t)" wire:navigate>{{ __('common.actions.edit') }}</x-ui.button>
        @if ($active)
            @unless ($t->user)
                <x-ui.button variant="secondary" icon="key-round" wire:click="open('login')">{{ __('madrasa.teachers.create_login') }}</x-ui.button>
            @endunless
            <x-ui.button variant="secondary" icon="user-x" wire:click="open('deactivate')">{{ __('madrasa.teachers.deactivate') }}</x-ui.button>
        @else
            <x-ui.confirm action="reactivate" tone="success" icon="user-check" :title="__('madrasa.teachers.reactivate')" :message="__('madrasa.teachers.reactivate_text')">{{ __('madrasa.teachers.reactivate') }}</x-ui.confirm>
        @endif
    </x-ui.page-header>

    @if ($pw = session('teacher_password'))
        <x-ui.alert tone="success" class="mb-6" :title="__('madrasa.teachers.login_created')">
            {{ __('users.fields.username') }}: <span class="font-mono font-semibold">{{ $pw['username'] }}</span> ·
            {{ __('madrasa.teachers.temp_password') }}: <span class="font-mono font-semibold">{{ $pw['password'] }}</span>
            <p class="mt-1 text-xs">{{ __('madrasa.teachers.temp_password_help') }}</p>
        </x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('common.labels.details')" class="lg:col-span-1">
            <dl class="grid gap-x-6">
                <x-ui.description :label="__('common.labels.status')"><x-ui.badge :enum="$t->status" /></x-ui.description>
                <x-ui.description :label="__('madrasa.person.resident')">
                    @can('residents.view')
                        <a href="{{ route('jamaat.residents.show', $t->resident) }}" wire:navigate class="text-brand-700 hover:underline">{{ $t->resident->code }}</a>
                    @else
                        {{ $t->resident->code }}
                    @endcan
                </x-ui.description>
                <x-ui.description :label="__('residents.fields.mobile')">{{ $t->resident->mobile ?: '—' }}</x-ui.description>
                <x-ui.description :label="__('madrasa.teachers.joining_date')">{{ $t->joining_date->translatedFormat('d M Y') }}</x-ui.description>
                @if ($t->leaving_date)
                    <x-ui.description :label="__('madrasa.teachers.leaving_date')">{{ $t->leaving_date->translatedFormat('d M Y') }}</x-ui.description>
                @endif
                <x-ui.description :label="__('madrasa.teachers.login')">
                    @if ($t->user)
                        <span class="font-mono">{{ $t->user->username }}</span>
                        @unless ($t->user->is_active)<span class="text-xs text-ink-muted">({{ __('common.labels.inactive') }})</span>@endunless
                    @else
                        —
                    @endif
                </x-ui.description>
                @if ($t->notes)
                    <x-ui.description :label="__('common.labels.notes')"><span class="whitespace-pre-line">{{ $t->notes }}</span></x-ui.description>
                @endif
            </dl>
        </x-ui.card>

        <x-ui.card :title="__('madrasa.teachers.assignments')" :padded="false" class="lg:col-span-2">
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>{{ __('madrasa.classes.division') }}</x-ui.th>
                    <x-ui.th>{{ __('madrasa.subjects.title') }}</x-ui.th>
                </x-slot:head>
                @forelse ($this->assignments as $a)
                    <tr>
                        <x-ui.td>
                            <a href="{{ route('madrasa.classes.show', $a['division']) }}" wire:navigate class="font-medium text-brand-700 hover:underline">{{ $a['division']->label() }}</a>
                            @if ($a['class_teacher'])<span class="ml-1 text-xs text-ink-muted">· {{ __('madrasa.teachers.class_teacher') }}</span>@endif
                        </x-ui.td>
                        <x-ui.td class="text-ink-muted">{{ implode(', ', $a['subjects']) ?: '—' }}</x-ui.td>
                    </tr>
                @empty
                    <tr><td colspan="2"><x-ui.empty-state compact icon="school" :title="__('madrasa.teachers.no_assignments')" /></td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>
    </div>

    <x-ui.modal wire:model="dialog" :title="$dialog === 'login' ? __('madrasa.teachers.create_login') : __('madrasa.teachers.deactivate')">
        @if ($dialog === 'login')
            <div class="space-y-4">
                <x-form.field :label="__('users.fields.username')" for="username" required>
                    <x-form.input name="username" wire:model="username" autocomplete="off" />
                </x-form.field>
                <x-form.field :label="__('users.fields.email')" for="email">
                    <x-form.input name="email" type="email" wire:model="email" />
                </x-form.field>
            </div>
        @elseif ($dialog === 'deactivate')
            <p class="mb-4 text-sm text-ink-muted">{{ __('madrasa.teachers.deactivate_text') }}</p>
            <x-form.field :label="__('madrasa.teachers.leaving_date')" for="leaving_date" required>
                <x-form.input name="leaving_date" type="date" wire:model="leaving_date" />
            </x-form.field>
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('dialog', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            @if ($dialog)
                <x-ui.button :variant="$dialog === 'deactivate' ? 'danger' : 'primary'" wire:click="{{ $dialog }}" :loading="$dialog">{{ __('common.actions.save') }}</x-ui.button>
            @endif
        </x-slot:footer>
    </x-ui.modal>
</div>
