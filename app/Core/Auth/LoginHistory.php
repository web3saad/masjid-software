<?php

namespace App\Core\Auth;

use App\Core\Tenancy\BelongsToMasjid;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('login_history')]
#[Fillable(['user_id', 'username_attempted', 'event', 'ip_address', 'user_agent'])]
class LoginHistory extends Model
{
    use BelongsToMasjid;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'event' => LoginEvent::class,
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
