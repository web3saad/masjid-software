<?php

namespace App\Modules\Madrasa\Http;

use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Printable student ID cards for one division (8 per A4 page). */
class IdCardController
{
    public function __invoke(Request $request): View
    {
        $division = Division::with(['madrasaClass', 'academicYear'])->findOrFail((int) $request->query('division'));

        $enrollments = $division->enrollments()->where('status', EnrollmentStatus::Active)
            ->with('student.resident.photo')
            ->orderBy('roll_number')->get();

        return view('madrasa.print.id-cards', compact('division', 'enrollments'));
    }
}
