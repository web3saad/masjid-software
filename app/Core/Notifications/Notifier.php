<?php

namespace App\Core\Notifications;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/** Sends in-app notifications to the active users who hold a permission. */
final class Notifier
{
    /** @param array<string, string|int> $params */
    public function toPermission(string $permission, string $key, array $params = [], ?string $url = null, ?int $except = null, string $icon = 'bell'): void
    {
        $users = User::query()->where('is_active', true)
            ->when($except, fn ($q) => $q->whereKeyNot($except))
            ->get()
            ->filter(fn (User $u) => $u->can($permission));

        $this->send($users, $key, $params, $url, $icon);
    }

    /**
     * @param  iterable<User>  $users
     * @param  array<string, string|int>  $params
     */
    public function send(iterable $users, string $key, array $params = [], ?string $url = null, string $icon = 'bell'): void
    {
        $users = $users instanceof Collection ? $users : collect($users);

        if ($users->isNotEmpty()) {
            Notification::send($users, new AppNotification($key, $params, $url, $icon));
        }
    }
}
