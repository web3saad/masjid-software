<?php

namespace App\Core\Auth;

/**
 * The single source of truth for permissions (docs/architecture/03 §3).
 *
 * Module "system" and "jamaat" permissions can NEVER be given to a teacher.
 */
final class PermissionCatalogue
{
    public const MODULE_SYSTEM = 'system';

    public const MODULE_JAMAAT = 'jamaat';

    public const MODULE_MADRASA = 'madrasa';

    /** @var array<string, string> permission name => module */
    public const PERMISSIONS = [
        // System
        'users.manage' => self::MODULE_SYSTEM,
        'settings.manage' => self::MODULE_SYSTEM,
        'audit.view' => self::MODULE_SYSTEM,

        // Jamaat
        'jamaat.dashboard' => self::MODULE_JAMAAT,
        'households.view' => self::MODULE_JAMAAT,
        'households.manage' => self::MODULE_JAMAAT,
        'households.archive' => self::MODULE_JAMAAT,
        'residents.view' => self::MODULE_JAMAAT,
        'residents.manage' => self::MODULE_JAMAAT,
        'residents.transfer' => self::MODULE_JAMAAT,
        'residents.status' => self::MODULE_JAMAAT,
        'residents.documents' => self::MODULE_JAMAAT,
        'accounts.view' => self::MODULE_JAMAAT,
        'accounts.record' => self::MODULE_JAMAAT,
        'accounts.approve' => self::MODULE_JAMAAT,
        'accounts.reverse' => self::MODULE_JAMAAT,
        'accounts.transfer' => self::MODULE_JAMAAT,
        'accounts.setup' => self::MODULE_JAMAAT,
        'accounts.close_year' => self::MODULE_JAMAAT,
        'marriage.view' => self::MODULE_JAMAAT,
        'marriage.manage' => self::MODULE_JAMAAT,
        'marriage.verify' => self::MODULE_JAMAAT,
        'marriage.approve' => self::MODULE_JAMAAT,
        'welfare.view' => self::MODULE_JAMAAT,
        'welfare.manage' => self::MODULE_JAMAAT,
        'welfare.approve' => self::MODULE_JAMAAT,
        'welfare.confidential' => self::MODULE_JAMAAT,
        'registry.view' => self::MODULE_JAMAAT,
        'registry.manage' => self::MODULE_JAMAAT,
        'events.manage' => self::MODULE_JAMAAT,
        'jamaat.reports' => self::MODULE_JAMAAT,

        // Madrasa
        'madrasa.dashboard' => self::MODULE_MADRASA,
        'madrasa.teach' => self::MODULE_MADRASA,
        'academics.manage' => self::MODULE_MADRASA,
        'teachers.manage' => self::MODULE_MADRASA,
        'students.view' => self::MODULE_MADRASA,
        'students.manage' => self::MODULE_MADRASA,
        'attendance.mark' => self::MODULE_MADRASA,
        'attendance.correct' => self::MODULE_MADRASA,
        'exams.manage' => self::MODULE_MADRASA,
        'marks.enter' => self::MODULE_MADRASA,
        'marks.unlock' => self::MODULE_MADRASA,
        'results.publish' => self::MODULE_MADRASA,
        'results.principal_remarks' => self::MODULE_MADRASA,
        'madrasa.reports' => self::MODULE_MADRASA,
    ];

    /** Granted to every teacher through the role. */
    public const TEACHER_DEFAULTS = [
        'madrasa.teach',
        'attendance.mark',
        'attendance.correct',
        'marks.enter',
        'marks.unlock',
        'results.publish',
        'results.principal_remarks',
        'madrasa.reports',
    ];

    /** May be granted to an individual teacher by an admin. Empty: every teacher permission comes with the role. */
    public const TEACHER_GRANTABLE = [];

    /** Admin-role permissions: everything except the teacher's own workspace. */
    public static function adminPermissions(): array
    {
        return array_values(array_diff(array_keys(self::PERMISSIONS), ['madrasa.teach']));
    }

    public static function moduleOf(string $permission): ?string
    {
        return self::PERMISSIONS[$permission] ?? null;
    }

    /**
     * Permissions grouped by module, for the user-management screen.
     *
     * @return array<string, list<string>>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::PERMISSIONS as $name => $module) {
            $groups[$module][] = $name;
        }

        return $groups;
    }

    /** Translated, human-readable label for a permission. */
    public static function label(string $permission): string
    {
        return __('permissions.'.$permission);
    }
}
