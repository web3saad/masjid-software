<?php

use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Accounting\Livewire\Collections\Monthly;
use App\Modules\Accounting\Livewire\Collections\Show;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Services\CollectionService;
use App\Modules\Community\Livewire\Households\Form as HouseholdForm;
use App\Modules\Community\Livewire\Residents\Form as ResidentForm;
use App\Modules\Community\Models\Area;
use App\Modules\Community\Models\Household;
use App\Modules\Platform\Livewire\Register;
use App\Modules\Platform\Models\Masjid;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/*
| Security regression tests: attacks a signed-in user could try through the
| browser (forged Livewire payloads, script injection, hostile uploads).
*/

beforeEach(function () {
    $this->seed(ReferenceDataSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function otherMasjidHousehold(): Household
{
    $other = makeMasjid(['name' => 'Other Jamaat']);

    return app(Tenancy::class)->run($other, fn () => Household::factory()->create(['monthly_contribution' => 100, 'status' => 'active']));
}

it('escapes script tags saved in names (stored XSS)', function () {
    $payload = '<script>alert("x")</script>';
    Household::factory()->create(['house_name' => $payload, 'status' => 'active']);

    $this->get(route('jamaat.households.index'))
        ->assertOk()
        ->assertDontSee($payload, false)
        ->assertSee(e($payload), false);
});

it('refuses a forged change to a locked Livewire property', function () {
    $category = IncomeCategory::where('is_contribution', false)->firstOrFail();
    $collection = app(CollectionService::class)->create(['name' => 'Fund', 'income_category_id' => $category->id, 'default_amount' => '100']);

    Livewire::test(Show::class, ['collection' => $collection])->set('collectionId', 999);
})->throws(CannotUpdateLockedPropertyException::class);

it('does not let a Livewire action reach another masjid\'s household', function () {
    $theirs = otherMasjidHousehold();
    FinancialAccount::create(['name' => 'Cash', 'type' => 'cash']);

    Livewire::test(Monthly::class)->call('collect', $theirs->id)->assertStatus(404);
});

it('does not let a household form be pointed at another masjid\'s area', function () {
    $theirArea = app(Tenancy::class)->run(makeMasjid(['name' => 'Other']), fn () => Area::factory()->create());

    Livewire::test(HouseholdForm::class)
        ->set('house_name', 'Test Owner')
        ->set('address_line', 'Road')
        ->set('area_id', $theirArea->id)
        ->call('save')
        ->assertHasErrors('area_id');
});

it('rejects a PHP file disguised as a photo', function () {
    Storage::fake();
    $household = Household::factory()->create();

    Livewire::test(ResidentForm::class)
        ->set('household_id', $household->id)
        ->set('full_name', 'Upload Test')
        ->set('photo', UploadedFile::fake()->create('shell.php.jpg', 2, 'application/x-php'))
        ->call('save')
        ->assertHasErrors('photo');
});

it('stops a teacher from opening admin-only forms', function () {
    $this->actingAs(User::factory()->teacher()->create())
        ->get(route('jamaat.households.create'))->assertForbidden();
    $this->get(route('admin.users.index'))->assertForbidden();
    $this->get(route('platform.dashboard'))->assertForbidden();
});

it('ignores sign-ups from bots that fill the hidden field', function () {
    auth()->logout();
    $before = Masjid::count();

    Livewire::test(Register::class)
        ->set('website', 'http://spam.example')
        ->set('masjid_name', 'Bot Masjid')->set('city', 'X')->set('contact_name', 'Bot')
        ->set('phone', '9000000000')->set('username', 'botuser')
        ->set('password', 'Strong@12345')->set('password_confirmation', 'Strong@12345')->set('terms', true)
        ->call('register');

    expect(Masjid::count())->toBe($before);
});

it('refuses weak passwords on sign-up', function () {
    auth()->logout();

    Livewire::test(Register::class)
        ->set('masjid_name', 'Weak Masjid')->set('city', 'X')->set('contact_name', 'A')
        ->set('phone', '9000000000')->set('username', 'weakuser')
        ->set('password', '123456')->set('password_confirmation', '123456')->set('terms', true)
        ->call('register')
        ->assertHasErrors('password');
});

it('does not let a user make themselves platform admin through mass assignment', function () {
    $user = User::factory()->create();

    expect(fn () => $user->fill(['is_platform_admin' => true, 'masjid_id' => null]))->toThrow(MassAssignmentException::class)
        ->and($user->fresh()->isPlatformAdmin())->toBeFalse();
});

it('rejects an unsigned Razorpay webhook', function () {
    $this->postJson(route('razorpay.webhook'), ['event' => 'payment.captured', 'payload' => []])
        ->assertStatus(400);
});

it('sends the language switcher back only to pages on this site', function () {
    $this->from('https://evil.example/phish')->post(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('home'));

    $this->from(url('/jamaat/households?search=x'))->post(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect('/jamaat/households?search=x');
});

it('sends a Content-Security-Policy that blocks framing and foreign scripts', function () {
    $csp = $this->get(route('login'))->headers->get('Content-Security-Policy');

    expect($csp)->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toContain("script-src 'self'")
        ->not->toContain('script-src *');
});

it('keeps the billing page for administrators', function () {
    $this->get(route('subscription'))->assertOk();
    $this->actingAs(User::factory()->teacher()->create())->get(route('subscription'))->assertForbidden();
});

it('limits how many requests one signed-in user can make per minute', function () {
    config(['app.user_requests_per_minute' => 3]);

    foreach (range(1, 3) as $i) {
        $this->get(route('profile'))->assertOk();
    }

    $this->get(route('profile'))->assertTooManyRequests();
});
