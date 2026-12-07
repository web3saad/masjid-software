<?php

namespace App\Modules\Madrasa\Livewire\Attendance;

use App\Core\Settings\Settings;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Attendance\Enums\AttendanceStatus;
use App\Modules\Madrasa\Attendance\Models\AttendanceSheet;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Teaching\TeacherScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Choose a division and date; shows each division's status for that date. */
class Picker extends Component
{
    #[Url(except: '')]
    public string $date = '';

    public function mount(): void
    {
        Gate::authorize('attendance.mark');
        $this->date = $this->date ?: now()->toDateString();
    }

    #[Computed]
    public function divisions(): Collection
    {
        $scope = TeacherScope::divisionIds(auth()->user(), 'attendance.correct');

        return Division::query()->with('madrasaClass')
            ->where('academic_year_id', AcademicYear::current()?->id)
            ->when($scope !== null, fn ($q) => $q->whereIn('id', $scope))
            ->withCount(['enrollments as students_count' => fn ($q) => $q->where('status', EnrollmentStatus::Active)])
            ->get()->sortBy(fn (Division $d) => [$d->madrasaClass->level, $d->name])->values();
    }

    #[Computed]
    public function sheets(): Collection
    {
        return AttendanceSheet::query()
            ->whereIn('division_id', $this->divisions->pluck('id'))
            ->whereDate('attendance_date', $this->safeDate())
            ->withCount([
                'records as present_count' => fn ($q) => $q->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late]),
                'records as absent_count' => fn ($q) => $q->where('status', AttendanceStatus::Absent),
            ])
            ->get()->groupBy('division_id');
    }

    public function safeDate(): string
    {
        try {
            $d = CarbonImmutable::parse($this->date);
        } catch (\Throwable) {
            $d = now()->toImmutable();
        }

        return min($d, now()->toImmutable())->toDateString();
    }

    public function render(Settings $settings)
    {
        return view('madrasa.attendance.picker', ['sessions' => max(1, (int) $settings->get('madrasa.sessions_per_day', 1))])
            ->title(__('madrasa.attendance.title'));
    }
}
