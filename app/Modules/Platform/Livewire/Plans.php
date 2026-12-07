<?php

namespace App\Modules\Platform\Livewire;

use App\Core\Audit\AuditLogger;
use App\Core\Livewire\Concerns\HasToasts;
use App\Modules\Platform\Models\Plan;
use Livewire\Component;

/** Subscription plans offered on the registration page. Prices are per month. */
class Plans extends Component
{
    use HasToasts;

    public mixed $dialog = false;

    public ?int $editingId = null;

    public array $form = [];

    public function create(): void
    {
        $this->editingId = null;
        $this->form = ['name' => '', 'price_monthly' => '', 'description' => '', 'is_active' => true, 'sort_order' => (int) Plan::query()->max('sort_order') + 1];
        $this->resetErrorBag();
        $this->dialog = true;
    }

    public function edit(int $id): void
    {
        $plan = Plan::query()->findOrFail($id);
        $this->editingId = $plan->id;
        $this->form = $plan->only(['name', 'price_monthly', 'description', 'is_active', 'sort_order']);
        $this->resetErrorBag();
        $this->dialog = true;
    }

    public function save(AuditLogger $audit): void
    {
        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:60'],
            'form.price_monthly' => ['required', 'numeric', 'min:0', 'max:999999'],
            'form.description' => ['nullable', 'string', 'max:255'],
            'form.is_active' => ['boolean'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ], [], collect(__('console.plans.fields'))->mapWithKeys(fn ($label, $field) => ["form.$field" => $label])->all())['form'];

        $plan = $this->editingId ? tap(Plan::query()->findOrFail($this->editingId))->update($data) : Plan::query()->create($data);
        $audit->record($this->editingId ? 'plan_updated' : 'plan_created', $plan, null, $plan->only(['name', 'price_monthly', 'is_active']));

        $this->dialog = false;
        $this->toast(__('console.plans.saved'));
    }

    public function render()
    {
        return view('platform.plans', [
            'plans' => Plan::query()->withCount('masjids')->orderBy('sort_order')->get(),
        ])->title(__('console.plans.title'));
    }
}
