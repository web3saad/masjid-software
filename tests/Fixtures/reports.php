<?php

use App\Models\User;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;

return fn (User $admin, Household $household, Resident $resident): array => [
    'report' => 'residents',
    'format' => 'print',
];
