<?php

namespace App\Core\Sequences;

use App\Core\Tenancy\BelongsToMasjid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('number_sequences')]
#[Fillable(['key', 'prefix', 'next_value', 'padding'])]
class NumberSequence extends Model
{
    use BelongsToMasjid;

    public const CREATED_AT = null;
}
