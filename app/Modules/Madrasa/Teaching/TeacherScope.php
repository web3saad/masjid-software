<?php

namespace App\Modules\Madrasa\Teaching;

use App\Models\User;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;

/**
 * Which divisions a user may work with. Admins holding the "all records" permission
 * see everything (null); teachers see only their current-year assignments.
 */
final class TeacherScope
{
    /**
     * @return list<int>|null null means unrestricted
     */
    public static function divisionIds(User $user, string $allPermission): ?array
    {
        if ($user->can($allPermission)) {
            return null;
        }

        $teacher = $user->teacher;

        return $teacher ? $teacher->assignedDivisionIds(AcademicYear::current()) : [];
    }

    public static function allowsDivision(User $user, string $allPermission, int $divisionId): bool
    {
        $ids = self::divisionIds($user, $allPermission);

        return $ids === null || in_array($divisionId, $ids, true);
    }

    /** A teacher may open a student only while the student sits in one of their divisions. */
    public static function allowsStudent(User $user, Student $student): bool
    {
        $ids = self::divisionIds($user, 'students.view');

        return $ids === null || StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('status', EnrollmentStatus::Active)
            ->whereIn('division_id', $ids)
            ->exists();
    }
}
