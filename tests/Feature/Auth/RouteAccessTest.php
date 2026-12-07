<?php

use App\Models\User;
use Illuminate\Routing\Route as RouteObject;
use Illuminate\Support\Facades\Route;

/**
 * The route sweep (docs/architecture/01 §7): walks every registered route, so
 * routes added in later phases are covered automatically.
 *
 * @return list<RouteObject>
 */
function appGetRoutes(callable $filter): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteObject $r) => in_array('GET', $r->methods(), true))
        ->filter($filter)
        ->values()
        ->all();
}

/**
 * @param  int|array<string, int|string>  $ids  one id for every parameter, or fixture ids keyed by parameter
 *                                              name ("route.name:param" overrides it for one route)
 */
function routeUrl(RouteObject $route, int|array $ids): string
{
    $uri = preg_replace_callback('/\{([^}?:]+)[^}]*\}/', fn ($m) => (string) (is_array($ids)
        ? ($ids[$route->getName().':'.$m[1]] ?? $ids[$m[1]] ?? 1)
        : $ids), $route->uri());

    return '/'.ltrim($uri, '/');
}

it('redirects guests to login from every authenticated page', function () {
    $routes = appGetRoutes(fn (RouteObject $r) => in_array('auth', $r->gatherMiddleware(), true)
        && ! str_starts_with($r->uri(), 'user/'));

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        $this->get(routeUrl($route, ['date' => now()->toDateString(), 'format' => 'csv']))->assertRedirect(route('login'));
    }
});

it('blocks teachers from every Jamaat and administration route', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();

    $routes = appGetRoutes(fn (RouteObject $r) => preg_match('#^(jamaat|admin)(/|$)#', $r->uri()) === 1);

    expect(count($routes))->toBeGreaterThanOrEqual(5);

    foreach ($routes as $route) {
        $this->actingAs($teacher)->get(routeUrl($route, $admin->id))->assertForbidden();
    }
});

/** Madrasa routes reserved for admins (role:jamaat_admin only). */
function madrasaAdminRoute(RouteObject $r): bool
{
    return str_starts_with($r->uri(), 'madrasa') && in_array('role:jamaat_admin', $r->gatherMiddleware(), true);
}

it('blocks teachers from every Madrasa admin route', function () {
    $teacher = User::factory()->teacher()->create();
    $routes = appGetRoutes(fn (RouteObject $r) => madrasaAdminRoute($r));

    expect(count($routes))->toBeGreaterThanOrEqual(10);

    foreach ($routes as $route) {
        $this->actingAs($teacher)->get(routeUrl($route, 1).'?division=1')->assertForbidden();
    }
});

it('lets admins open every Jamaat, administration and Madrasa page', function () {
    $admin = User::factory()->admin()->create();
    $ids = routeFixtures($admin);

    // Every page except the teacher's own workspace (madrasa/my…), which admins may not open.
    $routes = appGetRoutes(fn (RouteObject $r) => preg_match('#^(jamaat|admin|madrasa|reports|notifications)(/|$)#', $r->uri()) === 1
        && ! str_starts_with($r->uri(), 'madrasa/my')
        && ! isset($r->defaults['destination'])); // Route::redirect

    foreach ($routes as $route) {
        $url = routeUrl($route, $ids).($route->getName() === 'madrasa.students.id-cards' ? '?division='.$ids['division'] : '');
        $response = $this->actingAs($admin)->get($url);
        expect($response->status())->toBe(200, 'GET /'.$route->uri().' returned '.$response->status());
    }
});

it('keeps admins out of the teacher workspace', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('madrasa.my.dashboard'))->assertForbidden();
});

it('lets teachers open their dashboard and profile', function () {
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($teacher)->get(route('madrasa.my.dashboard'))->assertOk();
    $this->actingAs($teacher)->get(route('profile'))->assertOk();
});

it('builds the sidebar from permissions: teachers see no Jamaat or admin items', function () {
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($teacher)->get(route('madrasa.my.dashboard'))
        ->assertSee(__('nav.madrasa.my_dashboard'))
        ->assertDontSee('href="'.route('jamaat.dashboard').'"', false)
        ->assertDontSee('href="'.route('admin.users.index').'"', false)
        ->assertDontSee('href="'.route('madrasa.dashboard').'"', false)
        ->assertDontSee(__('nav.admin.users'));
});

it('sends security headers', function () {
    $this->get('/login')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});
