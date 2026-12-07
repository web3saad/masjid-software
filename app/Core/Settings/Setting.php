<?php

namespace App\Core\Settings;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('application_settings')]
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
