<?php

namespace App\Modules\Reports\Livewire;

class MadrasaReports extends Catalogue
{
    public function mount(string $group = 'madrasa'): void
    {
        parent::mount('madrasa');
    }
}
