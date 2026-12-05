<?php

namespace App\Modules\Community\Livewire\Households;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Community\Enums\HouseholdStatus;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Community\Services\HouseholdService;
use App\Modules\Community\Services\ResidentService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    use HasToasts;

    #[Locked]
    public int $householdId;

    public ?int $newHeadId = null;

    public bool $showArchive = false;

    public string $archiveReason = '';

    public function mount(Household $household): void
    {
        Gate::authorize('households.view');
        $this->householdId = $household->id;
        $this->newHeadId = $household->head_resident_id;
    }

    #[Computed]
    public function household(): Household
    {
        return Household::with(['area', 'head', 'creator'])->findOrFail($this->householdId);
    }

    #[Computed]
    public function members()
    {
        return Resident::query()
            ->where('household_id', $this->householdId)
            ->orderByRaw("relation_to_head = 'head' DESC")
            ->orderBy('date_of_birth')
            ->get();
    }

    #[Computed]
    public function transactions()
    {
        if (! Gate::allows('accounts.view')) {
            return collect();
        }

        return $this->household->transactions()->with(['incomeCategory', 'expenseCategory'])->latest('transaction_date')->latest('id')->limit(10)->get();
    }

    #[Computed]
    public function outstanding(): string
    {
        return (string) $this->household->contributionDues()
            ->whereIn('status', [DueStatus::Due, DueStatus::Partial])
            ->selectRaw('COALESCE(SUM(amount_due - amount_paid), 0) AS total')
            ->value('total');
    }

    public function changeHead(ResidentService $residents): void
    {
        Gate::authorize('households.manage');

        $resident = Resident::find($this->newHeadId);

        if (! $resident) {
            return;
        }

        try {
            $residents->assignHead($this->household, $resident);
            unset($this->household, $this->members);
            $this->toast(__('households.messages.head_changed'));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }
    }

    public function archive(HouseholdService $service): void
    {
        Gate::authorize('households.archive');
        $this->validate(['archiveReason' => ['required', 'string', 'min:5', 'max:500']], [], ['archiveReason' => __('common.labels.reason')]);

        try {
            $service->archive($this->household, $this->archiveReason);
            $this->showArchive = false;
            unset($this->household);
            $this->toast(__('households.messages.archived'));
        } catch (BusinessRuleException $e) {
            $this->showArchive = false;
            $this->toast($e->getMessage(), 'danger');
        }
    }

    public function setStatus(string $status, HouseholdService $service): void
    {
        Gate::authorize('households.manage');
        $service->setStatus($this->household, HouseholdStatus::from($status));
        unset($this->household);
        $this->toast(__('households.messages.updated'));
    }

    public function render()
    {
        return view('community.households.show')->title($this->household->code);
    }
}
