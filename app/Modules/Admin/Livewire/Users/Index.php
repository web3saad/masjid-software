<?php

namespace App\Modules\Admin\Livewire\Users;

use App\Core\Auth\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    private const SORTABLE = ['name', 'username', 'last_login_at', 'created_at'];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $role = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: 'name')]
    public string $sortBy = 'name';

    #[Url(except: 'asc')]
    public string $sortDirection = 'asc';

    public function mount(): void
    {
        Gate::authorize('users.manage');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'role', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function sort(string $field): void
    {
        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortBy = $field;
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'role', 'status');
        $this->resetPage();
    }

    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $sortBy = in_array($this->sortBy, self::SORTABLE, true) ? $this->sortBy : 'name';
        $direction = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $term = trim($this->search);

        return User::query()
            ->with('roles:id,name')
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('username', 'like', $like)
                    ->orWhere('email', 'like', $like));
            })
            ->when(Role::tryFrom($this->role), fn ($query, Role $role) => $query->role($role->value))
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy($sortBy, $direction)
            ->orderBy('id')
            ->paginate(25);
    }

    public function render()
    {
        return view('admin.users.index')->title(__('users.title'));
    }
}
