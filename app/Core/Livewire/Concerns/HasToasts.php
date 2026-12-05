<?php

namespace App\Core\Livewire\Concerns;

/**
 * Toast notifications from Livewire actions (rendered by <x-ui.toast-stack>).
 */
trait HasToasts
{
    protected function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', type: $type, message: $message);
    }

    /** Toast that survives a redirect. */
    protected function flashToast(string $message, string $type = 'success'): void
    {
        session()->flash('toast', ['type' => $type, 'message' => $message]);
    }
}
