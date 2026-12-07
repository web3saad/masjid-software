<?php

namespace App\Core\Notifications;

use Illuminate\Notifications\Notification;

/**
 * An in-app notification. It stores a translation key and its parameters, not text,
 * so each reader sees it in their own language.
 */
class AppNotification extends Notification
{
    /**
     * @param  string  $key  under notifications.messages, e.g. "approval_needed"
     * @param  array<string, string|int>  $params
     */
    public function __construct(
        public readonly string $key,
        public readonly array $params = [],
        public readonly ?string $url = null,
        public readonly string $icon = 'bell',
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['key' => $this->key, 'params' => $this->params, 'url' => $this->url, 'icon' => $this->icon];
    }
}
