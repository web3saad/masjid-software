<?php

namespace App\Core\Sequences;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('number_sequences')]
#[Fillable(['key', 'prefix', 'next_value', 'padding'])]
class NumberSequence extends Model
{
    public const CREATED_AT = null;
}
