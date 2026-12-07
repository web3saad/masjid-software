<?php

namespace App\Modules\Platform\Livewire\Masjids;

use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Models\Masjid;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Every masjid on the platform, searchable and filterable by subscription state. */
class Index extends Component
{
    use WithPagination;

    public const FILTERS = ['all', 'trial', 'active', 'expired', 'suspended'];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $filter = 'all';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'filter'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $today = CarbonImmutable::today()->toDateString();
        $graceStart = CarbonImmutable::today()->subDays((int) config('platform.grace_days'))->toDateString();
        $term = trim($this->search);

        $masjids = Masjid::query()->with('plan')->withCount('users')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")->orWhere('city', 'like', "%{$term}%")
                ->orWhere('contact_phone', 'like', "%{$term}%")->orWhere('contact_email', 'like', "%{$term}%")
                ->orWhere('contact_name', 'like', "%{$term}%")))
            ->when($this->filter === 'trial', fn ($q) => $q->where('status', MasjidStatus::Trial)->whereDate('trial_ends_at', '>=', $today))
            ->when($this->filter === 'active', fn ($q) => $q->where('status', MasjidStatus::Active)
                ->where(fn ($w) => $w->whereNull('paid_until')->orWhereDate('paid_until', '>=', $graceStart)))
            ->when($this->filter === 'expired', fn ($q) => $q->where(fn ($w) => $w
                ->where(fn ($t) => $t->where('status', MasjidStatus::Trial)->whereDate('trial_ends_at', '<', $today))
                ->orWhere(fn ($a) => $a->where('status', MasjidStatus::Active)->whereDate('paid_until', '<', $graceStart))))
            ->when($this->filter === 'suspended', fn ($q) => $q->whereIn('status', [MasjidStatus::Suspended, MasjidStatus::Cancelled]))
            ->latest()->paginate(25);

        return view('platform.masjids.index', ['masjids' => $masjids])->title(__('console.masjids.title'));
    }
}
