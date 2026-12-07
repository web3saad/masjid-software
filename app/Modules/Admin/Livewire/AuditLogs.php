<?php

namespace App\Modules\Admin\Livewire;

use App\Core\Audit\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Who changed what and when. Read-only. */
class AuditLogs extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $event = '';

    #[Url(except: '')]
    public string $user = '';

    #[Url(except: '')]
    public string $subject = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public ?int $expanded = null;

    public function mount(): void
    {
        Gate::authorize('audit.view');
    }

    public function updated(string $name): void
    {
        if ($name !== 'expanded') {
            $this->resetPage();
        }
    }

    public function toggle(int $id): void
    {
        $this->expanded = $this->expanded === $id ? null : $id;
    }

    #[Computed]
    public function options(): array
    {
        return [
            'events' => collect(trans('audit.events'))->sort()->all(),
            'subjects' => collect(trans('audit.subjects'))->sort()->all(),
            'users' => User::query()->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    #[Computed]
    public function logs(): LengthAwarePaginator
    {
        return AuditLog::query()->with('user:id,name')
            ->when($this->event !== '', fn ($q) => $q->where('event', $this->event))
            ->when($this->user !== '', fn ($q) => $q->where('user_id', (int) $this->user))
            ->when($this->subject !== '', fn ($q) => $q->where('auditable_type', $this->subject))
            ->when($this->validDate($this->from), fn ($q) => $q->where('created_at', '>=', $this->from.' 00:00:00'))
            ->when($this->validDate($this->to), fn ($q) => $q->where('created_at', '<=', $this->to.' 23:59:59'))
            ->orderByDesc('id')
            ->paginate(30);
    }

    private function validDate(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    }

    public function render()
    {
        return view('admin.audit-logs')->title(__('audit.title'));
    }
}
