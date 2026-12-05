<?php

namespace App\Core\Livewire\Concerns;

use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Json;

/**
 * Search endpoints for <x-form.lookup>. Each checks its own permission.
 */
trait LooksUpRecords
{
    /**
     * @return list<array{id: int, label: string, sub: string}>
     */
    #[Json]
    public function lookupHouseholds(string $term, mixed $extra = null): array
    {
        Gate::authorize('households.view');

        $like = '%'.addcslashes(trim($term), '\\%_').'%';

        return Household::query()
            ->with(['head:id,full_name', 'area'])
            ->notArchived()
            ->where(fn ($q) => $q->where('code', 'like', $like)
                ->orWhere('house_name', 'like', $like)
                ->orWhere('mobile', 'like', $like)
                ->orWhereHas('head', fn ($h) => $h->where('full_name', 'like', $like)))
            ->orderBy('code')
            ->limit(12)
            ->get()
            ->map(fn (Household $h) => [
                'id' => $h->id,
                'label' => $h->code.' · '.($h->head?->full_name ?? $h->house_name ?? __('households.no_head')),
                'sub' => trim(($h->house_name ? $h->house_name.', ' : '').$h->address_line.' · '.$h->area?->name),
            ])
            ->all();
    }

    /**
     * @param  mixed  $extra  optional filter: 'male' | 'female' | 'living'
     * @return list<array{id: int, label: string, sub: string}>
     */
    #[Json]
    public function lookupResidents(string $term, mixed $extra = null): array
    {
        Gate::authorize('residents.view');

        $like = '%'.addcslashes(trim($term), '\\%_').'%';

        return Resident::query()
            ->with('household:id,code')
            ->where(fn ($q) => $q->where('full_name', 'like', $like)
                ->orWhere('full_name_local', 'like', $like)
                ->orWhere('code', 'like', $like)
                ->orWhere('mobile', 'like', $like))
            ->when(in_array($extra, ['male', 'female'], true), fn ($q) => $q->where('gender', $extra))
            ->when($extra !== null, fn ($q) => $q->where('status', '!=', ResidentStatus::Deceased))
            ->orderBy('full_name')
            ->limit(12)
            ->get()
            ->map(fn (Resident $r) => [
                'id' => $r->id,
                'label' => $r->full_name.' ('.$r->code.')',
                'sub' => collect([$r->household?->code, $r->age() !== null ? __('residents.age_years', ['age' => $r->age()]) : null, $r->father_name ? __('residents.child_of', ['name' => $r->father_name]) : null])->filter()->implode(' · '),
            ])
            ->all();
    }
}
