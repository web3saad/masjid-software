<?php

namespace App\Modules\Madrasa\Reports;

use App\Core\Reports\Report;
use App\Models\User;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Teaching\TeacherScope;

/** Madrasa reports: teachers only ever see their own divisions. */
abstract class MadrasaReport extends Report
{
    public function group(): string
    {
        return 'madrasa';
    }

    public function permission(): string
    {
        return 'madrasa.reports';
    }

    /** Division ids of the current year the user may report on, optionally narrowed to one. @return list<int> */
    protected function divisionIds(User $user, string $division = ''): array
    {
        $scope = TeacherScope::divisionIds($user, 'students.view');
        $ids = Division::query()->where('academic_year_id', AcademicYear::current()?->id)
            ->when($scope !== null, fn ($q) => $q->whereIn('id', $scope))->pluck('id')->all();

        return $division !== '' ? array_values(array_intersect($ids, [(int) $division])) : $ids;
    }

    /** @return array<string, string> */
    protected function divisionOptions(bool $withAll = true): array
    {
        $options = Division::query()->with('madrasaClass')->where('academic_year_id', AcademicYear::current()?->id)->get()
            ->sortBy(fn (Division $d) => [$d->madrasaClass->level, $d->name])
            ->mapWithKeys(fn (Division $d) => [(string) $d->id => $d->label()])->all();

        return $withAll ? ['' => __('madrasa.students.all_divisions')] + $options : $options;
    }

    /** @return array<string, string> */
    protected function examOptions(): array
    {
        return Examination::query()->whereIn('status', [ExamStatus::Review, ExamStatus::Published, ExamStatus::Archived])
            ->orderByDesc('starts_on')->limit(30)->get()
            ->mapWithKeys(fn (Examination $x) => [(string) $x->id => $x->name])->all();
    }

    protected function percent(int $part, int $total): string
    {
        return $total > 0 ? number_format($part * 100 / $total, 1) : '';
    }
}
