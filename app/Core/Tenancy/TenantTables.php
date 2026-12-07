<?php

namespace App\Core\Tenancy;

/** Tables that carry masjid_id. */
final class TenantTables
{
    /** Filtered by masjid in validation rules (users is deliberately absent). */
    public const SCOPED = [
        'login_history', 'audit_logs', 'approval_records', 'application_settings', 'files', 'number_sequences',
        'areas', 'households', 'residents', 'resident_history',
        'financial_years', 'funds', 'financial_accounts', 'income_categories', 'expense_categories',
        'transactions', 'ledger_entries', 'contribution_dues', 'contribution_allocations',
        'marriage_applications', 'marriage_parties', 'marriage_witnesses', 'marriage_documents',
        'welfare_requests', 'welfare_payments', 'birth_records', 'death_records', 'events', 'announcements',
        'academic_years', 'classes', 'divisions', 'subjects', 'class_subjects',
        'teachers', 'teacher_class_assignments', 'teacher_subject_assignments', 'students', 'student_enrollments',
        'attendance_sheets', 'attendance', 'grade_scales', 'grade_scale_bands',
        'examinations', 'examination_subjects', 'marks', 'report_cards',
        'collections', 'collection_dues',
    ];

    /** masjid_id may be null: platform-level rows and platform administrators. */
    public const NULLABLE = ['users', 'login_history', 'audit_logs'];

    /** @return list<string> every table that gets a masjid_id column */
    public static function all(): array
    {
        return [...self::SCOPED, 'users'];
    }
}
