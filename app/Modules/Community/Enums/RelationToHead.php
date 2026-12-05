<?php

namespace App\Modules\Community\Enums;

use App\Core\Support\Enums\HasLabel;

enum RelationToHead: string
{
    use HasLabel;

    case Head = 'head';
    case Spouse = 'spouse';
    case Son = 'son';
    case Daughter = 'daughter';
    case Father = 'father';
    case Mother = 'mother';
    case Sibling = 'sibling';
    case Grandchild = 'grandchild';
    case InLaw = 'in_law';
    case Other = 'other';
}
