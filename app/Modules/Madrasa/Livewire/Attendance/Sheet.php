<?php

namespace App\Modules\Madrasa\Livewire\Attendance;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Settings\Settings;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Attendance\Enums\AttendanceStatus;
use App\Modules\Madrasa\Attendance\Models\AttendanceSheet;
use App\Modules\Madrasa\Attendance\Services\AttendanceService;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Mobile-first attendance sheet for one division, date and session. */
class Sheet extends Component
{
    use HasToasts;

    #[Locked]
    public int $divisionId;

    #[Locked]
    public string $date;

    #[Url]
    public int $session = 1;

    /** enrollment id => status */
    public array $statuses = [];

    /** enrollment id => remark */
    public array $remarks = [];

    public string $reason = '';

    public function mount(Division $division, string $date, AttendanceService $service): void
    {
        Gate::authorize('attendance.mark');

        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        } catch (\Throwable) {
            abort(404);
        }

        abort_unless($day !== false, 404);
        $this->divisionId = $division->id;
        $this->date = $day->toDateString();

        $access = $service->access(auth()->user(), $division, $day);
        abort_if($access === 'not_assigned', 403);

        $this->load();
    }

    private function day(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date);
    }

    #[Computed]
    public function division(): Division
    {
        return Division::with(['madrasaClass', 'academicYear'])->findOrFail($this->divisionId);
    }

    #[Computed]
    public function enrollments(): Collection
    {
        return $this->division->enrollments()->where('status', EnrollmentStatus::Active)
            ->with('student.resident:id,full_name')->orderBy('roll_number')->get();
    }

    #[Computed]
    public function sheet(): ?AttendanceSheet
    {
        return AttendanceSheet::query()->with('marker:id,name')->where('division_id', $this->divisionId)
            ->whereDate('attendance_date', $this->date)->where('session', $this->session)->first();
    }

    public function updatedSession(): void
    {
        unset($this->sheet);
        $this->load();
    }

    private function load(): void
    {
        $existing = $this->sheet ? $this->sheet->records()->get()->keyBy('student_enrollment_id') : collect();
        $this->statuses = [];
        $this->remarks = [];

        foreach ($this->enrollments as $e) {
            $this->statuses[$e->id] = $existing->get($e->id)?->status->value ?? AttendanceStatus::Present->value;
            $this->remarks[$e->id] = (string) $existing->get($e->id)?->remarks;
        }
    }

    public function markAll(string $status): void
    {
        if (AttendanceStatus::tryFrom($status)) {
            foreach (array_keys($this->statuses) as $id) {
                $this->statuses[$id] = $status;
            }
        }
    }

    public function save(AttendanceService $service): void
    {
        Gate::authorize('attendance.mark');

        try {
            $service->save(auth()->user(), $this->division, $this->day(), $this->session, $this->statuses, $this->remarks, $this->reason ?: null);
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');

            return;
        }

        $this->reason = '';
        unset($this->sheet);
        $this->toast(__('madrasa.attendance.saved'));
    }

    public function render(AttendanceService $service)
    {
        $access = $service->access(auth()->user(), $this->division, $this->day());
        $counts = array_count_values($this->statuses);

        return view('madrasa.attendance.sheet', [
            'access' => $access,
            'needsReason' => $access === 'ok' && $service->needsReason($this->day(), $this->sheet),
            'counts' => $counts,
            'sessions' => max(1, (int) app(Settings::class)->get('madrasa.sessions_per_day', 1)),
        ])->title(__('madrasa.attendance.title').' · '.$this->division->label());
    }
}
