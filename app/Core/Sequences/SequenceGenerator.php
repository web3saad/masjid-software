<?php

namespace App\Core\Sequences;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Gap-free, race-free document numbers (HH-00001, RCP/2026-27/00001…).
 *
 * The sequence row is locked with SELECT … FOR UPDATE. When called inside a
 * business transaction the lock is held until that transaction commits, and a
 * rollback also rolls the counter back — so numbers are never skipped.
 */
class SequenceGenerator
{
    public function next(string $key, string $prefix = '', int $padding = 5): string
    {
        return DB::transaction(function () use ($key, $prefix, $padding): string {
            $sequence = $this->lockedSequence($key, $prefix, $padding);

            $value = $sequence->next_value;
            $sequence->next_value = $value + 1;
            $sequence->save();

            return $sequence->prefix.str_pad((string) $value, $sequence->padding, '0', STR_PAD_LEFT);
        });
    }

    private function lockedSequence(string $key, string $prefix, int $padding): NumberSequence
    {
        $sequence = NumberSequence::query()->where('key', $key)->lockForUpdate()->first();

        if ($sequence) {
            return $sequence;
        }

        try {
            NumberSequence::create(['key' => $key, 'prefix' => $prefix, 'next_value' => 1, 'padding' => $padding]);
        } catch (UniqueConstraintViolationException) {
            // Another request created it first — fall through and lock it.
        }

        return NumberSequence::query()->where('key', $key)->lockForUpdate()->firstOrFail();
    }
}
