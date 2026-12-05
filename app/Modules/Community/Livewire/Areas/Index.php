<?php

namespace App\Modules\Community\Livewire\Areas;

use App\Core\Livewire\Concerns\HasToasts;
use App\Modules\Community\Models\Area;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Localities used to group households. Names in all three languages. */
class Index extends Component
{
    use HasToasts;

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public string $name_en = '';

    public string $name_kn = '';

    public string $name_ml = '';

    public string $code = '';

    public int $sort_order = 0;

    public bool $is_active = true;

    public function mount(): void
    {
        Gate::authorize('households.view');
    }

    #[Computed]
    public function areas()
    {
        return Area::query()->withCount('households')->orderBy('sort_order')->orderBy('id')->get();
    }

    public function create(): void
    {
        Gate::authorize('households.manage');
        $this->reset('editingId', 'name_en', 'name_kn', 'name_ml', 'code', 'sort_order', 'is_active');
        $this->sort_order = (int) Area::max('sort_order') + 1;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('households.manage');
        $area = Area::findOrFail($id);
        $this->editingId = $area->id;
        $this->name_en = (string) $area->getTranslation('name', 'en', false);
        $this->name_kn = (string) $area->getTranslation('name', 'kn', false);
        $this->name_ml = (string) $area->getTranslation('name', 'ml', false);
        $this->code = (string) $area->code;
        $this->sort_order = $area->sort_order;
        $this->is_active = $area->is_active;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('households.manage');

        $v = $this->validate([
            'name_en' => ['required', 'string', 'max:100'],
            'name_kn' => ['nullable', 'string', 'max:100'],
            'name_ml' => ['nullable', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20', Rule::unique('areas', 'code')->ignore($this->editingId)],
            'sort_order' => ['integer', 'min:0', 'max:65000'],
            'is_active' => ['boolean'],
        ], [], ['name_en' => __('areas.fields.name_en')]);

        $data = [
            'name' => array_filter(['en' => $v['name_en'], 'kn' => $v['name_kn'] ?: null, 'ml' => $v['name_ml'] ?: null]),
            'code' => $v['code'] ?: null,
            'sort_order' => $v['sort_order'],
            'is_active' => $v['is_active'],
        ];

        $this->editingId ? Area::findOrFail($this->editingId)->update($data) : Area::create($data);

        $this->showForm = false;
        unset($this->areas);
        $this->toast(__('areas.messages.saved'));
    }

    public function render()
    {
        return view('community.areas.index')->title(__('areas.title'));
    }
}
