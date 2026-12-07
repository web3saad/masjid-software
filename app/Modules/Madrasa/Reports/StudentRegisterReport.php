<?php

namespace App\Modules\Madrasa\Reports;

use App\Models\User;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;

class StudentRegisterReport extends MadrasaReport
{
    public function key(): string
    {
        return 'student-register';
    }

    public function filters(): array
    {
        return ['division' => ['type' => 'select', 'label' => __('madrasa.classes.division'), 'options' => $this->divisionOptions(), 'default' => '']];
    }

    public function columns(): array
    {
        return [__('madrasa.classes.division'), __('madrasa.students.roll'), __('madrasa.students.code'), __('madrasa.students.admission'),
            __('residents.fields.full_name'), __('residents.fields.gender'), __('residents.fields.date_of_birth'), __('madrasa.students.guardian'), __('madrasa.students.guardian_mobile')];
    }

    public function rows(array $filters, User $user): array
    {
        return StudentEnrollment::query()->with(['division.madrasaClass', 'student.resident'])
            ->whereIn('division_id', $this->divisionIds($user, $filters['division']))->where('status', 'active')
            ->get()->sortBy(fn ($e) => [$e->division->madrasaClass->level, $e->division->name, $e->roll_number])
            ->map(fn ($e) => [$e->division->label(), $e->roll_number, $e->student->code, $e->student->admission_no, $e->student->resident->full_name,
                $e->student->resident->gender?->label(), $this->date($e->student->resident->date_of_birth), $e->student->guardian_name, $e->student->guardian_mobile])
            ->values()->all();
    }
}
