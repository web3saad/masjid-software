<?php

namespace App\Modules\Registry\Livewire\Deaths;

use App\Modules\Registry\Models\DeathRecord;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Show extends Component
{
    public DeathRecord $death;

    public function mount(DeathRecord $death): void
    {
        Gate::authorize('registry.view');
        $this->death = $death->load(['resident.household.head', 'creator']);
    }

    public function render()
    {
        return view('registry.deaths.show')->title($this->death->registration_no);
    }
}
