<?php

namespace App\Modules\Events\Enums;

use App\Core\Support\Enums\HasLabel;

enum AnnouncementAudience: string
{
    use HasLabel;

    case All = 'all';
    case Admins = 'admins';
    case Teachers = 'teachers';
}
