<?php

namespace App\Core\Support;

use App\Core\Audit\AuditLog;
use App\Core\Auth\LoginHistory;
use App\Core\Files\File;
use App\Core\Sequences\NumberSequence;
use App\Core\Settings\Setting;
use App\Core\Workflow\ApprovalRecord;
use App\Models\User;
use App\Modules\Accounting\Models\Collection;
use App\Modules\Accounting\Models\CollectionDue;
use App\Modules\Accounting\Models\ContributionAllocation;
use App\Modules\Accounting\Models\ContributionDue;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\FinancialYear;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Models\LedgerEntry;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Community\Models\Area;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Community\Models\ResidentHistory;
use App\Modules\Events\Models\Announcement;
use App\Modules\Events\Models\Event;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\ClassSubject;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\GradeScale;
use App\Modules\Madrasa\Academics\Models\GradeScaleBand;
use App\Modules\Madrasa\Academics\Models\MadrasaClass;
use App\Modules\Madrasa\Academics\Models\Subject;
use App\Modules\Madrasa\Attendance\Models\Attendance;
use App\Modules\Madrasa\Attendance\Models\AttendanceSheet;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Models\ExaminationSubject;
use App\Modules\Madrasa\Examinations\Models\Mark;
use App\Modules\Madrasa\Examinations\Models\ReportCard;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Models\TeacherClassAssignment;
use App\Modules\Madrasa\Teachers\Models\TeacherSubjectAssignment;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Marriage\Models\MarriageDocument;
use App\Modules\Marriage\Models\MarriageParty;
use App\Modules\Marriage\Models\MarriageWitness;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Models\Plan;
use App\Modules\Registry\Models\BirthRecord;
use App\Modules\Registry\Models\DeathRecord;
use App\Modules\Welfare\Models\WelfarePayment;
use App\Modules\Welfare\Models\WelfareRequest;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Short, stable names stored in *_type columns (audit_logs, files, approval_records,
 * user_roles…) instead of PHP class names, so code can be refactored safely.
 */
final class MorphMap
{
    public const MAP = [
        'user' => User::class,
        'masjid' => Masjid::class,
        'plan' => Plan::class,
        'role' => Role::class,
        'permission' => Permission::class,
        'audit_log' => AuditLog::class,
        'login_history' => LoginHistory::class,
        'approval_record' => ApprovalRecord::class,
        'setting' => Setting::class,
        'file' => File::class,
        'number_sequence' => NumberSequence::class,
        'area' => Area::class,
        'household' => Household::class,
        'resident' => Resident::class,
        'resident_history' => ResidentHistory::class,
        'financial_year' => FinancialYear::class,
        'fund' => Fund::class,
        'financial_account' => FinancialAccount::class,
        'income_category' => IncomeCategory::class,
        'expense_category' => ExpenseCategory::class,
        'transaction' => Transaction::class,
        'ledger_entry' => LedgerEntry::class,
        'contribution_due' => ContributionDue::class,
        'collection' => Collection::class,
        'collection_due' => CollectionDue::class,
        'contribution_allocation' => ContributionAllocation::class,
        'marriage_application' => MarriageApplication::class,
        'marriage_party' => MarriageParty::class,
        'marriage_witness' => MarriageWitness::class,
        'marriage_document' => MarriageDocument::class,
        'welfare_request' => WelfareRequest::class,
        'welfare_payment' => WelfarePayment::class,
        'birth_record' => BirthRecord::class,
        'death_record' => DeathRecord::class,
        'event' => Event::class,
        'announcement' => Announcement::class,
        'academic_year' => AcademicYear::class,
        'madrasa_class' => MadrasaClass::class,
        'division' => Division::class,
        'subject' => Subject::class,
        'class_subject' => ClassSubject::class,
        'grade_scale' => GradeScale::class,
        'grade_scale_band' => GradeScaleBand::class,
        'teacher' => Teacher::class,
        'teacher_class_assignment' => TeacherClassAssignment::class,
        'teacher_subject_assignment' => TeacherSubjectAssignment::class,
        'student' => Student::class,
        'student_enrollment' => StudentEnrollment::class,
        'attendance_sheet' => AttendanceSheet::class,
        'attendance' => Attendance::class,
        'examination' => Examination::class,
        'examination_subject' => ExaminationSubject::class,
        'mark' => Mark::class,
        'report_card' => ReportCard::class,
    ];
}
