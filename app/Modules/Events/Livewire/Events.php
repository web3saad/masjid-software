<?php

namespace App\Modules\Events\Livewire;

use App\Core\Livewire\Concerns\HasToasts;
use App\Modules\Events\Enums\EventCategory;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Events list (upcoming / past) with create and edit in a dialog. */
class Events extends Component
{
    use HasToasts, WithPagination;

    #[Url(except: 'upcoming')]
    public string $view = 'upcoming';

    #[Url(except: '')]
    public string $category = '';

    public bool $editing = false;

    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('events.manage');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['view', 'category'], true)) {
            $this->resetPage();
        }
    }

    #[Computed]
    public function events(): LengthAwarePaginator
    {
        return Event::query()
            ->with('creator:id,name')
            ->when($this->view === 'upcoming', fn ($q) => $q->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at'))
            ->when($this->view === 'past', fn ($q) => $q->where('starts_at', '<', now()->startOfDay())->orderByDesc('starts_at'))
            ->when(EventCategory::tryFrom($this->category), fn ($q, $c) => $q->where('category', $c))
            ->paginate(20);
    }

    public function create(): void
    {
        $this->edit(null);
    }

    public function edit(?int $id): void
    {
        Gate::authorize('events.manage');
        $event = $id ? Event::findOrFail($id) : null;

        $this->resetValidation();
        $this->editingId = $event?->id;
        $this->form = [
            'title' => $event?->title ?? '',
            'description' => $event?->description ?? '',
            'category' => $event?->category->value ?? 'religious',
            'date' => $event?->starts_at->toDateString() ?? now()->toDateString(),
            'start_time' => $event && ! $event->is_all_day ? $event->starts_at->format('H:i') : '',
            'end_time' => $event?->ends_at?->format('H:i') ?? '',
            'is_all_day' => $event?->is_all_day ?? false,
            'venue' => $event?->venue ?? '',
            'status' => $event?->status->value ?? 'scheduled',
        ];
        $this->editing = true;
    }

    public function save(): void
    {
        Gate::authorize('events.manage');

        $v = $this->validate([
            'form.title' => ['required', 'string', 'max:200'],
            'form.description' => ['nullable', 'string', 'max:5000'],
            'form.category' => ['required', Rule::enum(EventCategory::class)],
            'form.date' => ['required', 'date'],
            'form.is_all_day' => ['boolean'],
            'form.start_time' => [Rule::requiredIf(! $this->form['is_all_day']), 'nullable', 'date_format:H:i'],
            'form.end_time' => ['nullable', 'date_format:H:i', 'after:form.start_time'],
            'form.venue' => ['nullable', 'string', 'max:200'],
            'form.status' => ['required', Rule::enum(EventStatus::class)],
        ], [], [
            'form.title' => __('events.fields.title'),
            'form.start_time' => __('events.fields.start_time'),
            'form.end_time' => __('events.fields.end_time'),
        ])['form'];

        $start = Carbon::parse($v['date'].' '.($v['is_all_day'] ? '00:00' : $v['start_time']));
        $data = [
            'title' => $v['title'],
            'description' => $v['description'] ?: null,
            'category' => $v['category'],
            'starts_at' => $start,
            'ends_at' => ! $v['is_all_day'] && $v['end_time'] ? Carbon::parse($v['date'].' '.$v['end_time']) : null,
            'is_all_day' => (bool) $v['is_all_day'],
            'venue' => $v['venue'] ?: null,
            'status' => $v['status'],
        ];

        $this->editingId ? Event::findOrFail($this->editingId)->update($data) : Event::create($data);

        $this->editing = false;
        unset($this->events);
        $this->toast(__('events.messages.saved'));
    }

    public function delete(int $id): void
    {
        Gate::authorize('events.manage');
        Event::findOrFail($id)->delete();
        unset($this->events);
        $this->toast(__('events.messages.deleted'));
    }

    public function render()
    {
        return view('events.events')->title(__('events.title'));
    }
}
