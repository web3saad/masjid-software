<?php

namespace App\Modules\Accounting\Livewire\Collections;

use App\Core\Livewire\Concerns\HasToasts;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Accounting\Models\Collection;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Services\CollectionService;
use App\Modules\Community\Models\Area;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Special (one-off) collections: Eid, a building fund, an event. */
class Index extends Component
{
    use HasToasts;

    #[Url(except: 'open')]
    public string $status = 'open';

    public bool $showCreate = false;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('accounts.view');
    }

    #[Computed]
    public function collections()
    {
        $open = [DueStatus::Due->value, DueStatus::Partial->value, DueStatus::Paid->value];

        return Collection::query()
            ->when(in_array($this->status, [Collection::OPEN, Collection::CLOSED], true), fn ($q) => $q->where('status', $this->status))
            ->withCount([
                'dues as households_count' => fn ($q) => $q->whereIn('status', $open),
                'dues as paid_count' => fn ($q) => $q->where('status', DueStatus::Paid),
            ])
            ->withSum(['dues as expected' => fn ($q) => $q->whereIn('status', $open)], 'amount_due')
            ->withSum('dues as collected', 'amount_paid')
            ->latest('id')
            ->get();
    }

    /** Income categories a collection can use: not the monthly contribution one. */
    #[Computed]
    public function categories(): array
    {
        return IncomeCategory::query()->where('is_active', true)->where('is_contribution', false)->orderBy('sort_order')->get()
            ->mapWithKeys(fn ($c) => [$c->id => $c->name])->all();
    }

    #[Computed]
    public function areas(): array
    {
        return Area::query()->orderBy('sort_order')->get()->mapWithKeys(fn ($a) => [$a->id => $a->name])->all();
    }

    public function create(): void
    {
        Gate::authorize('accounts.record');

        $default = IncomeCategory::query()->where('code', 'other_contribution')->where('is_active', true)->value('id')
            ?? array_key_first($this->categories);

        $this->form = ['name' => '', 'description' => '', 'income_category_id' => (string) $default, 'default_amount' => '', 'due_date' => '', 'area' => ''];
        $this->resetErrorBag();
        $this->showCreate = true;
    }

    public function save(CollectionService $service)
    {
        Gate::authorize('accounts.record');

        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:150'],
            'form.description' => ['nullable', 'string', 'max:500'],
            'form.income_category_id' => ['required', 'integer', Rule::exists('income_categories', 'id')->where('is_active', true)->where('is_contribution', false)],
            'form.default_amount' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'form.due_date' => ['nullable', 'date'],
            'form.area' => ['nullable', 'integer', Rule::exists('areas', 'id')],
        ], [], collect(__('accounting.collections.form'))->only(['name', 'description', 'default_amount', 'due_date'])
            ->mapWithKeys(fn ($label, $key) => ["form.$key" => $label])
            ->put('form.income_category_id', __('accounting.collections.form.category'))
            ->put('form.area', __('accounting.collections.form.who'))->all())['form'];

        $collection = $service->create([
            'name' => $data['name'],
            'description' => ($data['description'] ?? '') ?: null,
            'income_category_id' => (int) $data['income_category_id'],
            'default_amount' => $data['default_amount'],
            'due_date' => ($data['due_date'] ?? '') ?: null,
        ], ($data['area'] ?? '') !== '' ? (int) $data['area'] : null);

        $this->flashToast(__('accounting.collections.special.created', ['count' => $collection->dues()->count()]));

        return $this->redirectRoute('jamaat.collections.show', $collection, navigate: true);
    }

    public function render()
    {
        return view('accounting.collections.index')->title(__('accounting.collections.special.title'));
    }
}
