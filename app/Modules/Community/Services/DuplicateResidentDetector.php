<?php

namespace App\Modules\Community\Services;

use App\Core\Support\Text\TextNormalizer;
use App\Modules\Community\Models\Resident;
use Illuminate\Database\Eloquent\Collection;

/**
 * Possible duplicates of a person being registered (docs/architecture/02 §residents):
 * same normalised name and date of birth, same mobile with a similar name,
 * or same father's name with a similar name.
 */
class DuplicateResidentDetector
{
    /**
     * @return Collection<int, Resident>
     */
    public function find(string $fullName, ?string $dateOfBirth, ?string $mobile, ?string $fatherName, ?int $ignoreId = null): Collection
    {
        $key = TextNormalizer::searchKey($fullName);

        if ($key === '') {
            return new Collection;
        }

        $firstWord = explode(' ', $key)[0];
        $similar = '%'.addcslashes($firstWord, '\\%_').'%';
        $fatherKey = TextNormalizer::clean($fatherName);

        return Resident::query()
            ->with('household:id,code')
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where(function ($q) use ($key, $dateOfBirth, $mobile, $fatherKey, $similar) {
                $q->where(fn ($w) => $w->where('name_normalized', $key)->when($dateOfBirth, fn ($d) => $d->whereDate('date_of_birth', $dateOfBirth)));

                if (filled($mobile)) {
                    $q->orWhere(fn ($w) => $w->where('mobile', $mobile)->where('name_normalized', 'like', $similar));
                }

                if (filled($fatherKey)) {
                    $q->orWhere(fn ($w) => $w->where('father_name', $fatherKey)->where('name_normalized', 'like', $similar));
                }
            })
            ->limit(5)
            ->get();
    }
}
