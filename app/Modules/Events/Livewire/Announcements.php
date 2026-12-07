<?php

namespace App\Modules\Events\Livewire;

use App\Core\Livewire\Concerns\HasToasts;
use App\Modules\Events\Enums\AnnouncementAudience;
use App\Modules\Events\Models\Announcement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

/** Announcements shown on dashboards; drafts have no publish time. */
class Announcements extends Component
{
    use HasToasts, WithPagination;

    public bool $editing = false;

    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('events.manage');
    }

    #[Computed]
    public function announcements(): LengthAwarePaginator
    {
        return Announcement::query()->with('creator:id,name')->orderByDesc('is_pinned')->latest('id')->paginate(20);
    }

    public function create(): void
    {
        $this->edit(null);
    }

    public function edit(?int $id): void
    {
        Gate::authorize('events.manage');
        $a = $id ? Announcement::findOrFail($id) : null;

        $this->resetValidation();
        $this->editingId = $a?->id;
        $this->form = [
            'title' => $a?->title ?? '',
            'body' => $a?->body ?? '',
            'audience' => $a?->audience->value ?? 'all',
            'is_pinned' => $a?->is_pinned ?? false,
            'publish' => $a ? $a->published_at !== null : true,
            'expires_on' => $a?->expires_at?->toDateString() ?? '',
        ];
        $this->editing = true;
    }

    public function save(): void
    {
        Gate::authorize('events.manage');

        $v = $this->validate([
            'form.title' => ['required', 'string', 'max:200'],
            'form.body' => ['required', 'string', 'max:5000'],
            'form.audience' => ['required', Rule::enum(AnnouncementAudience::class)],
            'form.is_pinned' => ['boolean'],
            'form.publish' => ['boolean'],
            'form.expires_on' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], ['form.title' => __('events.fields.title'), 'form.body' => __('events.announcements.body')])['form'];

        $existing = $this->editingId ? Announcement::findOrFail($this->editingId) : null;
        $data = [
            'title' => $v['title'],
            'body' => $v['body'],
            'audience' => $v['audience'],
            'is_pinned' => (bool) $v['is_pinned'],
            'published_at' => $v['publish'] ? ($existing?->published_at ?? now()) : null,
            'expires_at' => $v['expires_on'] ? Carbon::parse($v['expires_on'])->endOfDay() : null,
        ];

        $existing ? $existing->update($data) : Announcement::create($data);

        $this->editing = false;
        unset($this->announcements);
        $this->toast(__('events.messages.saved'));
    }

    public function delete(int $id): void
    {
        Gate::authorize('events.manage');
        Announcement::findOrFail($id)->delete();
        unset($this->announcements);
        $this->toast(__('events.messages.deleted'));
    }

    public function render()
    {
        return view('events.announcements')->title(__('events.announcements.title'));
    }
}
