<?php

use App\Models\User;
use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Mail\SubscriptionReminder;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Services\ReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

function reminderMasjid(array $attributes = []): Masjid
{
    return makeMasjid($attributes + ['name' => 'Noor Masjid', 'contact_email' => 'office@noor.test']);
}

/** The reminder due for a masjid whose trial/plan ends the given number of days from "today". */
function dueWhen(MasjidStatus $status, int $daysLeft): ?string
{
    $today = CarbonImmutable::parse('2026-06-15');
    $end = $today->addDays($daysLeft);
    $masjid = reminderMasjid($status === MasjidStatus::Trial ? ['status' => $status, 'trial_ends_at' => $end] : ['status' => $status, 'paid_until' => $end]);

    return app(ReminderService::class)->due($masjid, $today);
}

it('picks the right reminder for each stage of a trial', function () {
    expect(dueWhen(MasjidStatus::Trial, 10))->toBeNull()
        ->and(dueWhen(MasjidStatus::Trial, 4))->toBeNull()
        ->and(dueWhen(MasjidStatus::Trial, 3))->toBe('trial_ending')
        ->and(dueWhen(MasjidStatus::Trial, 0))->toBe('trial_ending')
        ->and(dueWhen(MasjidStatus::Trial, -1))->toBe('ended')
        ->and(dueWhen(MasjidStatus::Trial, -22))->toBe('ended')     // 8 days left to deletion
        ->and(dueWhen(MasjidStatus::Trial, -23))->toBe('deletion')   // 7 days left
        ->and(dueWhen(MasjidStatus::Trial, -29))->toBe('deletion')
        ->and(dueWhen(MasjidStatus::Trial, -30))->toBeNull();        // erased tonight
});

it('picks the right reminder for each stage of a paid plan', function () {
    expect(dueWhen(MasjidStatus::Active, 8))->toBeNull()
        ->and(dueWhen(MasjidStatus::Active, 7))->toBe('plan_ending')
        ->and(dueWhen(MasjidStatus::Active, -1))->toBe('ended')
        ->and(dueWhen(MasjidStatus::Active, -25))->toBe('deletion');
});

it('never mails complimentary, suspended, cancelled or already erased masjids', function () {
    $service = app(ReminderService::class);
    $today = CarbonImmutable::parse('2026-06-15');

    expect($service->due(reminderMasjid(['status' => MasjidStatus::Active, 'paid_until' => null]), $today))->toBeNull()
        ->and($service->due(reminderMasjid(['status' => MasjidStatus::Suspended, 'paid_until' => '2026-06-16']), $today))->toBeNull()
        ->and($service->due(reminderMasjid(['status' => MasjidStatus::Cancelled, 'paid_until' => '2026-06-16']), $today))->toBeNull()
        ->and($service->due(reminderMasjid(['status' => MasjidStatus::Active, 'paid_until' => '2026-06-16', 'data_deleted_at' => now()]), $today))->toBeNull();
});

it('mails the contact address and every active administrator once, without duplicates', function () {
    Mail::fake();
    $masjid = reminderMasjid(['status' => MasjidStatus::Active, 'paid_until' => now()->addDays(5)]);
    $admin = fn (array $a) => User::factory()->admin()->create($a + ['masjid_id' => $masjid->id]);
    $admin(['email' => 'OFFICE@noor.test', 'username' => 'a1', 'locale' => 'ml']);   // same as the contact address
    $admin(['email' => 'second@noor.test', 'username' => 'a2']);
    $admin(['email' => 'gone@noor.test', 'username' => 'a3', 'is_active' => false]);
    $admin(['email' => null, 'username' => 'a4']);
    User::factory()->teacher()->create(['email' => 'teacher@noor.test', 'username' => 't1', 'masjid_id' => $masjid->id]);

    expect(app(ReminderService::class)->send($masjid))->toBe(2);

    Mail::assertSent(SubscriptionReminder::class, 2);
    Mail::assertSent(SubscriptionReminder::class, fn ($m) => $m->hasTo('office@noor.test') && $m->kind === 'plan_ending' && $m->locale === 'ml');
    Mail::assertSent(SubscriptionReminder::class, fn ($m) => $m->hasTo('second@noor.test'));
    Mail::assertNotSent(SubscriptionReminder::class, fn ($m) => $m->hasTo('gone@noor.test') || $m->hasTo('teacher@noor.test'));

    // Running the job again the same day, or the next, sends nothing more for this end date.
    expect(app(ReminderService::class)->send($masjid))->toBe(0);
    Mail::assertSent(SubscriptionReminder::class, 2);
});

it('starts a fresh round of reminders after a renewal moves the end date', function () {
    Mail::fake();
    $masjid = reminderMasjid(['status' => MasjidStatus::Active, 'paid_until' => now()->addDays(2)]);
    $service = app(ReminderService::class);

    expect($service->send($masjid))->toBe(1);

    $masjid->forceFill(['paid_until' => now()->addMonths(1)])->save();
    expect($service->send($masjid))->toBe(0); // far from the end

    $masjid->forceFill(['paid_until' => now()->addDays(1)])->save(); // a later period, ending soon again
    expect($service->send($masjid->refresh()))->toBe(1);
});

it('keeps trying tomorrow when nobody could be mailed', function () {
    Mail::fake();
    $masjid = reminderMasjid(['status' => MasjidStatus::Active, 'paid_until' => now()->addDays(2), 'contact_email' => null]);

    expect(app(ReminderService::class)->send($masjid))->toBe(0)
        ->and(DB::table('masjid_reminders')->count())->toBe(0);

    $masjid->forceFill(['contact_email' => 'late@noor.test'])->save();
    expect(app(ReminderService::class)->send($masjid))->toBe(1);
});

it('runs from the console, with a dry run that sends nothing', function () {
    Mail::fake();
    $masjid = reminderMasjid(['status' => MasjidStatus::Trial, 'trial_ends_at' => now()->addDays(2)]);

    $this->artisan('app:send-reminders', ['--dry-run' => true])->expectsOutputToContain('Would send trial_ending to #'.$masjid->id)->assertSuccessful();
    Mail::assertNothingSent();

    $this->artisan('app:send-reminders')->expectsOutputToContain('Sent trial_ending to #'.$masjid->id)->assertSuccessful();
    Mail::assertSent(SubscriptionReminder::class, fn ($m) => $m->hasTo('office@noor.test'));
});

it('writes each reminder in plain words with the real dates and price', function () {
    $masjid = reminderMasjid(['status' => MasjidStatus::Active, 'paid_until' => '2026-03-10']);
    $mail = new SubscriptionReminder($masjid->load('plan'), 'deletion', 'Admin');

    $mail->assertHasSubject('Your masjid’s records will be deleted on 09 April 2026');
    $mail->assertSeeInHtml('Noor Masjid');
    $mail->assertSeeInHtml('09 April 2026');
    $mail->assertSeeInHtml(route('subscription'), false);
});

it('now needs an e-mail address to register a masjid', function () {
    $this->get(route('register'))->assertOk();

    \Livewire\Livewire::test(\App\Modules\Platform\Livewire\Register::class)
        ->set('masjid_name', 'New Masjid')->set('city', 'Udupi')->set('contact_name', 'Admin')->set('phone', '9000000002')
        ->set('username', 'newone')->set('password', 'Secret-pass-2026')->set('password_confirmation', 'Secret-pass-2026')->set('terms', true)
        ->call('register')->assertHasErrors('email');
});
