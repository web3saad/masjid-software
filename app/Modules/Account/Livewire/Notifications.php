<?php

namespace App\Modules\Account\Livewire;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

/** The signed-in user's notifications. Opening one marks it read. */
class Notifications extends Component
{
    use WithPagination;

    #[Computed]
    public function items(): LengthAwarePaginator
    {
        return auth()->user()->notifications()->paginate(20);
    }

    public function open(string $id)
    {
        $n = auth()->user()->notifications()->findOrFail($id);
        $n->markAsRead();
        $url = $n->data['url'] ?? null;

        // Only follow links to this application.
        if (is_string($url) && str_starts_with($url, url('/'))) {
            return $this->redirect($url, navigate: true);
        }

        unset($this->items);

        return null;
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
        unset($this->items);
    }

    public function render()
    {
        return view('account.notifications')->title(__('notifications.title'));
    }
}
