<?php

namespace App\Core\Navigation;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * The sidebar. An item is shown only when (1) its route exists — modules that are
 * not built yet simply don't appear, so there are no dead links — and (2) the user
 * holds one of its permissions. Hiding is cosmetic: routes enforce the same permissions.
 */
class NavigationRegistry
{
    /** Pseudo-permission: shown only to platform administrators (who hold no roles). */
    public const PLATFORM = 'platform';

    /** @var array<string, array{label: string, items: list<NavItem>}> */
    private array $groups = [];

    public function group(string $key, string $label): self
    {
        $this->groups[$key] ??= ['label' => $label, 'items' => []];

        return $this;
    }

    public function add(string $group, NavItem $item): self
    {
        $this->groups[$group]['items'][] = $item;

        return $this;
    }

    /**
     * @return list<array{key: string, label: string, items: list<NavItem>}>
     */
    public function forUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $result = [];

        foreach ($this->groups as $key => $group) {
            $items = array_values(array_filter(
                $group['items'],
                fn (NavItem $item) => Route::has($item->route) && ($item->permissions === [self::PLATFORM]
                    ? $user->isPlatformAdmin()
                    : ! $user->isPlatformAdmin() && $user->canAny($item->permissions)),
            ));

            if ($items !== []) {
                $result[] = ['key' => $key, 'label' => $group['label'], 'items' => $items];
            }
        }

        return $result;
    }

    /** The full menu definition (docs/architecture/05 §2). */
    public static function defaults(): self
    {
        $nav = new self;

        $nav->group('jamaat', 'nav.groups.jamaat')
            ->add('jamaat', new NavItem('nav.jamaat.dashboard', 'jamaat.dashboard', 'layout-dashboard', ['jamaat.dashboard']))
            ->add('jamaat', new NavItem('nav.jamaat.households', 'jamaat.households.index', 'house', ['households.view'], 'jamaat.households.*'))
            ->add('jamaat', new NavItem('nav.jamaat.residents', 'jamaat.residents.index', 'users', ['residents.view'], 'jamaat.residents.*'))
            ->add('jamaat', new NavItem('nav.jamaat.collections', 'jamaat.collections.monthly', 'hand-coins', ['accounts.view'], 'jamaat.collections.*'))
            ->add('jamaat', new NavItem('nav.jamaat.accounts', 'jamaat.accounts.dashboard', 'wallet', ['accounts.view'], 'jamaat.accounts.*'))
            ->add('jamaat', new NavItem('nav.jamaat.marriages', 'jamaat.marriages.index', 'heart-handshake', ['marriage.view'], 'jamaat.marriages.*'))
            ->add('jamaat', new NavItem('nav.jamaat.welfare', 'jamaat.welfare.index', 'hand-heart', ['welfare.view'], 'jamaat.welfare.*'))
            ->add('jamaat', new NavItem('nav.jamaat.registry', 'jamaat.births.index', 'book-open-text', ['registry.view'], 'jamaat.births.*|jamaat.deaths.*'))
            ->add('jamaat', new NavItem('nav.jamaat.events', 'jamaat.events.index', 'calendar-days', ['events.manage'], 'jamaat.events.*|jamaat.announcements.*'))
            ->add('jamaat', new NavItem('nav.jamaat.reports', 'jamaat.reports', 'file-chart-column', ['jamaat.reports'], 'jamaat.reports*'));

        $nav->group('madrasa', 'nav.groups.madrasa')
            ->add('madrasa', new NavItem('nav.madrasa.dashboard', 'madrasa.dashboard', 'layout-dashboard', ['madrasa.dashboard']))
            ->add('madrasa', new NavItem('nav.madrasa.my_dashboard', 'madrasa.my.dashboard', 'layout-dashboard', ['madrasa.teach']))
            ->add('madrasa', new NavItem('nav.madrasa.my_classes', 'madrasa.my.classes', 'presentation', ['madrasa.teach']))
            ->add('madrasa', new NavItem('nav.madrasa.students', 'madrasa.students.index', 'graduation-cap', ['students.view', 'madrasa.teach'], 'madrasa.students.*'))
            ->add('madrasa', new NavItem('nav.madrasa.classes', 'madrasa.classes.index', 'school', ['academics.manage'], 'madrasa.classes.*|madrasa.academic-years*'))
            ->add('madrasa', new NavItem('nav.madrasa.subjects', 'madrasa.subjects', 'book-open', ['academics.manage'], 'madrasa.subjects*'))
            ->add('madrasa', new NavItem('nav.madrasa.teachers', 'madrasa.teachers.index', 'contact', ['teachers.manage'], 'madrasa.teachers.*'))
            ->add('madrasa', new NavItem('nav.madrasa.attendance', 'madrasa.attendance.index', 'clipboard-check', ['attendance.mark'], 'madrasa.attendance.*'))
            ->add('madrasa', new NavItem('nav.madrasa.examinations', 'madrasa.exams.index', 'file-pen-line', ['exams.manage', 'marks.enter'], 'madrasa.exams.*|madrasa.marks.*'))
            ->add('madrasa', new NavItem('nav.madrasa.results', 'madrasa.results.index', 'award', ['madrasa.reports'], 'madrasa.results.*|madrasa.report-cards.*'))
            ->add('madrasa', new NavItem('nav.madrasa.reports', 'madrasa.reports', 'file-chart-column', ['madrasa.reports'], 'madrasa.reports*'));

        $nav->group('admin', 'nav.groups.admin')
            ->add('admin', new NavItem('nav.admin.users', 'admin.users.index', 'user-cog', ['users.manage'], 'admin.users.*'))
            ->add('admin', new NavItem('nav.admin.settings', 'admin.settings', 'settings', ['settings.manage'], 'admin.settings*'))
            ->add('admin', new NavItem('nav.admin.audit', 'admin.audit-logs', 'scroll-text', ['audit.view'], 'admin.audit-logs*|admin.login-history*'))
            ->add('admin', new NavItem('nav.admin.subscription', 'subscription', 'wallet', ['settings.manage'], 'subscription'));

        $nav->group('platform', 'nav.groups.platform')
            ->add('platform', new NavItem('nav.platform.dashboard', 'platform.dashboard', 'layout-dashboard', [self::PLATFORM]))
            ->add('platform', new NavItem('nav.platform.masjids', 'platform.masjids.index', 'landmark', [self::PLATFORM], 'platform.masjids.*'))
            ->add('platform', new NavItem('nav.platform.plans', 'platform.plans', 'wallet', [self::PLATFORM], 'platform.plans'));

        return $nav;
    }
}
