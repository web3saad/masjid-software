<?php

namespace App\Modules\Platform\Enums;

/** Whether a masjid's people may use the system right now. */
enum Access: string
{
    /** Trial or paid, nothing to worry about. */
    case Ok = 'ok';
    /** Paid period ended a few days ago: still usable, with a warning. */
    case Grace = 'grace';
    /** Trial or paid period over: blocked until renewed. */
    case Expired = 'expired';
    /** Suspended or cancelled by the platform. */
    case Blocked = 'blocked';

    public function allowed(): bool
    {
        return $this === self::Ok || $this === self::Grace;
    }
}
