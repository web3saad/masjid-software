<?php

namespace App\Modules\Reports\Livewire;

use App\Core\Reports\ReportRegistry;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The list of reports for one group (Jamaat or Madrasa) that the user may open. */
class Catalogue extends Component
{
    #[Locked]
    public string $group = 'jamaat';

    public function mount(string $group = 'jamaat'): void
    {
        abort_unless(in_array($group, ['jamaat', 'madrasa'], true), 404);
        $this->group = $group;
    }

    public function render(ReportRegistry $registry)
    {
        return view('reports.catalogue', ['reports' => $registry->forGroup($this->group, auth()->user())])
            ->title(__('reports.title'));
    }
}
