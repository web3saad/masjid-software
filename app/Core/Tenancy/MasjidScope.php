<?php

namespace App\Core\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** Limits every query on a tenant-owned model to the current masjid. */
class MasjidScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (($id = tenant_id()) !== null) {
            $builder->where($model->qualifyColumn('masjid_id'), $id);
        }
    }
}
