<?php

namespace App\Modules\Community\Livewire\Households;

use App\Core\Export\CsvExport;
use App\Modules\Community\Enums\HouseholdStatus;
use App\Modules\Community\Models\Area;
use App\Modules\Community\Models\Household;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    private const SORTABLE = ['code', 'registration_date', 'members_count'];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $area = '';

    #[Url(except: 'active')]
    public string $status = 'active';

    #[Url(except: 'code')]
    public string $sortBy = 'code';

    #[Url(except: 'asc')]
    public string $sortDirection = 'asc';

    public function mount(): void
    {
        Gate::authorize('households.view');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'area', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function sort(string $field): void
    {
        if (in_array($field, self::SORTABLE, true)) {
            $this->sortDirection = $this->sortBy === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
            $this->sortBy = $field;
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'area', 'status');
        $this->resetPage();
    }

    #[Computed]
    public function areas(): array
    {
        return Area::query()->orderBy('sort_order')->get()->mapWithKeys(fn (Area $a) => [$a->id => $a->name])->all();
    }

    private function query(): Builder
    {
        $term = trim($this->search);

        return Household::query()
            ->with(['head:id,full_name,full_name_local,mobile', 'area'])
            ->withCount(['members' => fn ($q) => $q->living()])
            ->when($term !== '', function (Builder $query) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $query->where(fn ($q) => $q->where('code', 'like', $like)
                    ->orWhere('house_name', 'like', $like)
                    ->orWhere('house_number', 'like', $like)
                    ->orWhere('address_line', 'like', $like)
                    ->orWhere('mobile', 'like', $like)
                    ->orWhereHas('head', fn ($h) => $h->where('full_name', 'like', $like)->orWhere('mobile', 'like', $like)));
            })
            ->when($this->area !== '', fn ($q) => $q->where('area_id', (int) $this->area))
            ->when(HouseholdStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s));
    }

    #[Computed]
    public function households(): LengthAwarePaginator
    {
        $sortBy = in_array($this->sortBy, self::SORTABLE, true) ? $this->sortBy : 'code';

        return $this->query()
            ->orderBy($sortBy, $this->sortDirection === 'desc' ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate(25);
    }

    public function export()
    {
        Gate::authorize('households.view');

        $rows = $this->query()->orderBy('code')->lazy(500)->map(fn (Household $h) => [
            $h->code, $h->head?->full_name, $h->house_name, $h->house_number, $h->address_line, $h->area?->name,
            $h->post_office, $h->pin_code, $h->mobile ?: $h->head?->mobile, $h->members_count,
            $h->monthly_contribution, $h->registration_date, $h->status,
        ]);

        return CsvExport::download('households', [
            __('households.fields.code'), __('households.fields.head'), __('households.fields.house_name'), __('households.fields.house_number'),
            __('households.fields.address_line'), __('households.fields.area'), __('households.fields.post_office'), __('households.fields.pin_code'),
            __('households.fields.mobile'), __('households.fields.members'), __('households.fields.monthly_contribution'),
            __('households.fields.registration_date'), __('common.labels.status'),
        ], $rows);
    }

    public function render()
    {
        return view('community.households.index')->title(__('households.title'));
    }
}
