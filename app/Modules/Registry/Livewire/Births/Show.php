<?php

namespace App\Modules\Registry\Livewire\Births;

use App\Modules\Registry\Models\BirthRecord;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Show extends Component
{
    public BirthRecord $birth;

    public function mount(BirthRecord $birth): void
    {
        Gate::authorize('registry.view');
        $this->birth = $birth->load(['child', 'household.head', 'father', 'mother', 'creator']);
    }

    public function render()
    {
        return view('registry.births.show')->title($this->birth->registration_no);
    }
}
