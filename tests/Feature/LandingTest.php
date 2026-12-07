<?php

use App\Models\User;

it('shows the landing page to signed-out visitors', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(__('landing.hero.title'))
        ->assertSee(route('login'), false)
        ->assertDontSee('noindex');
});

it('renders the landing page in every language', function (string $locale) {
    $this->withSession(['locale' => $locale])->get('/')
        ->assertOk()
        ->assertSee(__('landing.hero.title', [], $locale))
        ->assertSee('<html lang="'.$locale.'"', false);
})->with(['en', 'kn', 'ml']);

it('links the demo button to WhatsApp or email when configured', function () {
    config(['landing.whatsapp' => '+91 98765 43210', 'landing.email' => 'hello@example.test']);

    $this->get('/')->assertSee('https://wa.me/919876543210', false)->assertSee('mailto:hello@example.test', false);
});

it('still sends signed-in users to their dashboard', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/')->assertRedirect(route('jamaat.dashboard'));
});
