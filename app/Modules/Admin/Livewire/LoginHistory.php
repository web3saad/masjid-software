<?php

namespace App\Modules\Admin\Livewire;

use App\Core\Auth\LoginEvent;
use App\Core\Auth\LoginHistory as LoginHistoryModel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Sign-ins, failed attempts, lockouts and password changes. */
class LoginHistory extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $event = '';

    #[Url(except: '')]
    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('audit.view');
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function entries(): LengthAwarePaginator
    {
        $term = trim($this->search);

        return LoginHistoryModel::query()->with('user:id,name,username')
            ->when(LoginEvent::tryFrom($this->event), fn ($q, $e) => $q->where('event', $e))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->where(fn ($w) => $w->where('username_attempted', 'like', $like)->orWhere('ip_address', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('username', 'like', $like)));
            })
            ->orderByDesc('id')
            ->paginate(30);
    }

    public function render()
    {
        return view('admin.login-history')->title(__('audit.login_history'));
    }
}
