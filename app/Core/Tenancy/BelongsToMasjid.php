<?php

namespace App\Core\Tenancy;

use App\Modules\Platform\Models\Masjid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record owned by one masjid: queries see only the current masjid's rows,
 * and new rows are stamped with the current masjid.
 */
trait BelongsToMasjid
{
    public static function bootBelongsToMasjid(): void
    {
        static::addGlobalScope(new MasjidScope);

        static::creating(function (Model $model): void {
            if (! array_key_exists('masjid_id', $model->getAttributes()) && ($id = tenant_id()) !== null) {
                $model->setAttribute('masjid_id', $id);
            }
        });
    }

    public function masjid(): BelongsTo
    {
        return $this->belongsTo(Masjid::class);
    }
}
