<?php

use App\Core\Localization\TranslationChecker;
use App\Core\Support\Enums\HasLabel;
use App\Models\User;
use Symfony\Component\Finder\Finder;

it('has every English translation key in Kannada and Malayalam', function () {
    expect(app(TranslationChecker::class)->missing())->toBe([]);
});

it('switches language, saves it on the account, and returns to the same page', function () {
    $admin = User::factory()->admin()->create(['locale' => 'en']);

    $this->actingAs($admin)
        ->from(route('jamaat.dashboard'))
        ->post(route('locale.update'), ['locale' => 'ml'])
        ->assertRedirect(route('jamaat.dashboard'));

    expect($admin->fresh()->locale)->toBe('ml');

    $this->actingAs($admin->fresh())->get(route('jamaat.dashboard'))
        ->assertSee('lang="ml"', false)
        ->assertSee(__('dashboard.jamaat.title', [], 'ml'));
});

it('lets guests choose a language on the login page', function () {
    $this->from('/login')->post(route('locale.update'), ['locale' => 'kn'])->assertRedirect('/login');

    $this->get('/login')->assertSee('lang="kn"', false)->assertSee(__('auth.login.submit', [], 'kn'));
});

it('rejects unsupported languages', function () {
    $this->from('/login')->post(route('locale.update'), ['locale' => 'fr'])->assertSessionHasErrors('locale');

    $this->get('/login')->assertSee('lang="en"', false);
});

it('translates validation messages', function () {
    app()->setLocale('ml');

    $validator = validator(['email' => ''], ['email' => 'required']);

    expect($validator->errors()->first('email'))->toBe('ഇമെയിൽ ആവശ്യമാണ്.');
});

it('has a translated label for every enum case in every language', function () {
    $enums = [];
    foreach ((new Finder)->files()->in(app_path())->name('*.php') as $file) {
        $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
        if (enum_exists($class) && in_array(HasLabel::class, class_uses($class), true)) {
            $enums[] = $class;
        }
    }

    expect(count($enums))->toBeGreaterThanOrEqual(30);

    foreach (['en', 'kn', 'ml'] as $locale) {
        app()->setLocale($locale);
        foreach ($enums as $enum) {
            foreach ($enum::cases() as $case) {
                expect($case->label())->not->toStartWith('enums.', "{$enum}::{$case->name} missing in {$locale}");
            }
        }
    }
});
