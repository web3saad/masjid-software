<?php

namespace App\Core\Reports;

use App\Models\User;
use App\Modules\Madrasa\Reports as MadrasaReports;
use App\Modules\Reports\Jamaat as JamaatReports;

/** Every report the application offers, keyed by URL key. */
final class ReportRegistry
{
    /** @var list<class-string<Report>> */
    private const REPORTS = [
        JamaatReports\HouseholdsReport::class,
        JamaatReports\ResidentsReport::class,
        JamaatReports\TransactionsReport::class,
        JamaatReports\CategoryWiseReport::class,
        JamaatReports\OutstandingContributionsReport::class,
        JamaatReports\MarriageRegisterReport::class,
        JamaatReports\WelfareReport::class,
        JamaatReports\BirthRegisterReport::class,
        JamaatReports\DeathRegisterReport::class,
        MadrasaReports\StudentRegisterReport::class,
        MadrasaReports\MonthlyAttendanceReport::class,
        MadrasaReports\AbsenteesReport::class,
        MadrasaReports\LowAttendanceReport::class,
        MadrasaReports\MeritListReport::class,
        MadrasaReports\SubjectPerformanceReport::class,
    ];

    /** @return array<string, Report> */
    public function all(): array
    {
        $out = [];

        foreach (self::REPORTS as $class) {
            $report = app($class);
            $out[$report->key()] = $report;
        }

        return $out;
    }

    public function find(string $key): ?Report
    {
        return $this->all()[$key] ?? null;
    }

    /** @return array<string, Report> */
    public function forGroup(string $group, User $user): array
    {
        return array_filter($this->all(), fn (Report $r) => $r->group() === $group && $user->can($r->permission()));
    }
}
