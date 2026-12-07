<?php

namespace App\Core\Tenancy;

use App\Modules\Platform\Models\Masjid;

/**
 * The masjid the current request (or console task) works for.
 *
 * Every tenant-owned model is filtered by it (MasjidScope) and stamped with it on
 * create (BelongsToMasjid). It is set from the signed-in user by IdentifyMasjid, and
 * explicitly with run() in console commands. Platform administrators have none.
 */
final class Tenancy
{
    private ?Masjid $masjid = null;

    public function set(?Masjid $masjid): void
    {
        $this->masjid = $masjid;
    }

    public function masjid(): ?Masjid
    {
        return $this->masjid;
    }

    public function id(): ?int
    {
        return $this->masjid?->id;
    }

    public function active(): bool
    {
        return $this->masjid !== null;
    }

    /**
     * Run a callback as the given masjid, restoring the previous context afterwards.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function run(Masjid $masjid, callable $callback): mixed
    {
        $previous = $this->masjid;
        $this->masjid = $masjid;

        try {
            return $callback();
        } finally {
            $this->masjid = $previous;
        }
    }
}
