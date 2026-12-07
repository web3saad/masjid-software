<?php

namespace App\Modules\Platform\Enums;

enum MasjidStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('platform.status.'.$this->value);
    }
}
