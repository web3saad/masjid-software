<?php

use App\Core\Support\WhatsApp;
use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Accounting\Livewire\Collections\Index;
use App\Modules\Accounting\Livewire\Collections\Monthly;
use App\Modules\Accounting\Livewire\Collections\Show;
use App\Modules\Accounting\Models\Collection;
use App\Modules\Accounting\Models\CollectionDue;
use App\Modules\Accounting\Models\ContributionDue;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Accounting\Services\CollectionService;
use App\Modules\Accounting\Services\ContributionDueService;
use App\Modules\Accounting\Services\TransactionService;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use Carbon\CarbonImmutable;
use Database\Seeders\ReferenceDataSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(ReferenceDataSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
    $this->cash = FinancialAccount::create(['name' => 'Cash', 'type' => 'cash']);

    // Three households with different monthly amounts.
    $this->houses = collect([[200, '9876543210'], [150, '9876500000'], [300, null]])->map(function ($row, $i) {
        $household = Household::factory()->create(['monthly_contribution' => $row[0], 'mobile' => $row[1], 'status' => 'active']);
        $head = Resident::factory()->create(['mobile' => $row[1], 'household_id' => $household->id, 'relation_to_head' => 'head', 'full_name' => 'Head '.($i + 1)]);
        $household->update(['head_resident_id' => $head->id]);

        return $household->fresh();
    });

    $this->month = CarbonImmutable::today()->startOfMonth();
});

function payFor(Household $household, string $amount, array $extra = []): Transaction
{
    return app(TransactionService::class)->recordIncome($extra + [
        'financial_account_id' => FinancialAccount::query()->value('id'),
        'income_category_id' => IncomeCategory::where('code', 'monthly_contribution')->value('id'),
        'household_id' => $household->id,
        'amount' => $amount,
        'transaction_date' => now()->toDateString(),
    ]);
}

it('opens the collections pages for the accounts team only', function () {
    $this->get(route('jamaat.collections.monthly'))->assertOk();
    $this->get(route('jamaat.collections.index'))->assertOk();
    $this->get(route('jamaat.accounts.dues'))->assertRedirect('/jamaat/collections');

    $this->actingAs(User::factory()->teacher()->create())->get(route('jamaat.collections.monthly'))->assertForbidden();
});

it('offers to create the month’s list, then shows who paid and who is pending', function () {
    Livewire::test(Monthly::class)->assertSee(__('accounting.collections.monthly.not_generated', ['month' => $this->month->translatedFormat('F Y')]))
        ->call('generate');

    expect(ContributionDue::count())->toBe(3);
    payFor($this->houses[0], '200');

    $page = Livewire::test(Monthly::class);
    expect($page->get('summary'))->toMatchArray(['expected' => '650.00', 'collected' => '200.00', 'pending' => '450.00', 'households' => 3, 'settled' => 1]);

    $page->assertSee('Head 2')->assertSee('Head 3')->assertDontSee('Head 1')
        ->set('status', 'paid')->assertSee('Head 1')->assertDontSee('Head 2');
});

it('collects a payment from the list and clears the oldest month first', function () {
    $dues = app(ContributionDueService::class);
    $dues->generate($this->month->subMonth());
    $dues->generate($this->month);
    $house = $this->houses[1]; // 150 a month

    Livewire::test(Monthly::class)
        ->call('collect', $house->id)
        ->assertSet('payment.amount', '300')
        ->set('payment.amount', '150')
        ->call('saveCollect')
        ->assertHasNoErrors()
        ->assertSet('showCollect', false)
        ->assertNotSet('receiptId', null);

    $byMonth = ContributionDue::where('household_id', $house->id)->orderBy('period')->pluck('status')->all();
    expect($byMonth)->toBe([DueStatus::Paid, DueStatus::Due])
        ->and(Transaction::where('household_id', $house->id)->first()->voucher_no)->toStartWith('RCP/');
});

it('builds a WhatsApp reminder with the pending months and total, and remembers it was sent', function () {
    $dues = app(ContributionDueService::class);
    $dues->generate($this->month->subMonth());
    $dues->generate($this->month);
    $house = $this->houses[0];

    $page = Livewire::test(Monthly::class);
    $due = ContributionDue::where('household_id', $house->id)->whereDate('period', $this->month->toDateString())->first();
    $link = $page->instance()->reminderLink($due);

    expect($link)->toStartWith('https://wa.me/919876543210?text=')
        ->and(rawurldecode($link))->toContain('Head 1')->toContain(money('400'))->toContain($this->month->translatedFormat('M Y'));

    $page->call('reminded', $house->id);
    expect(ContributionDue::where('household_id', $house->id)->whereNull('last_reminded_at')->count())->toBe(0);

    // No mobile: no link.
    $noMobile = ContributionDue::where('household_id', $this->houses[2]->id)->whereDate('period', $this->month->toDateString())->first();
    expect($page->instance()->reminderLink($noMobile))->toBeNull();
});

it('shares the pending list for a WhatsApp group', function () {
    app(ContributionDueService::class)->generate($this->month);

    $text = rawurldecode(Livewire::test(Monthly::class)->get('shareLink'));

    expect($text)->toContain('Head 1')->toContain('Head 2')->toContain('Head 3')->toContain(money('650'));
});

it('normalises Indian mobile numbers for WhatsApp', function () {
    expect(WhatsApp::number('98765 43210'))->toBe('919876543210')
        ->and(WhatsApp::number('09876543210'))->toBe('919876543210')
        ->and(WhatsApp::number('+91 98765-43210'))->toBe('919876543210')
        ->and(WhatsApp::number('12345'))->toBeNull()
        ->and(WhatsApp::number(null))->toBeNull();
});

it('creates a special collection for every active household with an amount that can differ per household', function () {
    Household::factory()->create(['status' => 'inactive']);

    Livewire::test(Index::class)
        ->call('create')
        ->set('form.name', 'Eid collection')
        ->set('form.default_amount', '500')
        ->call('save')
        ->assertHasNoErrors();

    $collection = Collection::firstOrFail();
    expect($collection->dues()->count())->toBe(3)
        ->and((string) $collection->dues()->first()->amount_due)->toBe('500.00');

    $due = $collection->dues()->where('household_id', $this->houses[2]->id)->first();
    Livewire::test(Show::class, ['collection' => $collection])
        ->call('askAmount', $due->id)->set('amount', '1000')->call('saveAmount')->assertHasNoErrors();

    expect((string) $due->fresh()->amount_due)->toBe('1000.00');
});

it('does not let a special collection use the monthly contribution category', function () {
    Livewire::test(Index::class)
        ->call('create')
        ->set('form.name', 'Wrong')
        ->set('form.default_amount', '100')
        ->set('form.income_category_id', IncomeCategory::where('code', 'monthly_contribution')->value('id'))
        ->call('save')
        ->assertHasErrors('form.income_category_id');
});

it('collects towards a special collection, allows part payments, and undoes a reversed payment', function () {
    $collection = app(CollectionService::class)->create([
        'name' => 'Roof fund', 'income_category_id' => IncomeCategory::where('code', 'other_contribution')->value('id'), 'default_amount' => 1000,
    ]);
    $due = $collection->dues()->where('household_id', $this->houses[0]->id)->first();

    $page = Livewire::test(Show::class, ['collection' => $collection])->call('collect', $due->id)->assertSet('payment.amount', '1000');

    $page->set('payment.amount', '1500')->call('saveCollect')->assertHasErrors('payment.amount');
    $page->set('payment.amount', '400')->call('saveCollect')->assertHasNoErrors();
    expect($due->fresh()->status)->toBe(DueStatus::Partial);

    $page->call('collect', $due->id)->assertSet('payment.amount', '600')->call('saveCollect')->assertHasNoErrors();
    expect($due->fresh()->status)->toBe(DueStatus::Paid)
        ->and(ContributionDue::count())->toBe(0); // a collection payment never touches the monthly dues

    $payment = Transaction::where('collection_due_id', $due->id)->latest('id')->first();
    app(TransactionService::class)->reverse($payment, 'Entered twice');
    expect($due->fresh()->status)->toBe(DueStatus::Partial)->and((string) $due->fresh()->amount_paid)->toBe('400.00');
});

it('stops payments on a closed collection and can add households registered later', function () {
    $collection = app(CollectionService::class)->create([
        'name' => 'Eid', 'income_category_id' => IncomeCategory::where('code', 'other_contribution')->value('id'), 'default_amount' => 300,
    ]);

    Household::factory()->create(['status' => 'active']);
    Livewire::test(Show::class, ['collection' => $collection])->call('addHouseholds');
    expect($collection->dues()->count())->toBe(4);

    Livewire::test(Show::class, ['collection' => $collection])->call('setOpen', false);
    $due = $collection->dues()->first();

    Livewire::test(Show::class, ['collection' => $collection])
        ->set('payment', ['amount' => '300', 'transaction_date' => now()->toDateString(), 'payment_method' => 'cash', 'financial_account_id' => (string) $this->cash->id, 'reference_no' => ''])
        ->call('collect', $due->id)->call('saveCollect')
        ->assertHasErrors('payment.amount');
    expect(CollectionDue::where('status', 'paid')->count())->toBe(0);
});

it('keeps another masjid’s collections out of reach', function () {
    $collection = app(CollectionService::class)->create([
        'name' => 'Mine', 'income_category_id' => IncomeCategory::where('code', 'other_contribution')->value('id'), 'default_amount' => 100,
    ]);
    $other = makeMasjid(['name' => 'Other']);
    $theirs = app(Tenancy::class)->run($other, function () {
        (new ReferenceDataSeeder)->run();

        return app(CollectionService::class)->create([
            'name' => 'Theirs', 'income_category_id' => IncomeCategory::where('code', 'other_contribution')->value('id'), 'default_amount' => 100,
        ]);
    });

    $this->get(route('jamaat.collections.show', $collection))->assertOk();
    $this->get(route('jamaat.collections.show', $theirs->id))->assertNotFound();
});
