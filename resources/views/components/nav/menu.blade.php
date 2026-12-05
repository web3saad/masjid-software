@props(['groups', 'mobile' => false])

<div class="space-y-6">
    @foreach ($groups as $group)
        <div>
            <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-gold-500"
               @unless ($mobile) x-show="!collapsed" @endunless>
                {{ __($group['label']) }}
            </p>
            @unless ($mobile)
                <div class="mx-3 mb-2 border-t border-white/10" x-show="collapsed" x-cloak></div>
            @endunless

            <ul class="space-y-0.5">
                @foreach ($group['items'] as $item)
                    @php($active = $item->isActive())
                    <li>
                        <a href="{{ route($item->route) }}" wire:navigate
                           @class([
                               'group relative flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors',
                               'bg-brand-950 font-medium text-white' => $active,
                               'text-white/75 hover:bg-white/5 hover:text-white' => ! $active,
                           ])
                           @if ($active) aria-current="page" @endif
                           @unless ($mobile) :title="collapsed ? @js(__($item->label)) : null" @endunless>
                            @if ($active)
                                <span class="absolute inset-y-1.5 left-0 w-[3px] rounded-r bg-gold-500" aria-hidden="true"></span>
                            @endif
                            <x-ui.icon :name="$item->icon" @class(['size-5 shrink-0', 'text-gold-500' => $active, 'text-white/60 group-hover:text-white/90' => ! $active]) />
                            <span class="truncate" @unless ($mobile) x-show="!collapsed" @endunless>{{ __($item->label) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
