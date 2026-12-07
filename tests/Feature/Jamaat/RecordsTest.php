<?php

use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Services\LedgerQuery;
use App\Modules\Accounting\Services\TransactionService;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Events\Enums\AnnouncementAudience;
use App\Modules\Events\Livewire\Announcements;
use App\Modules\Events\Livewire\Events;
use App\Modules\Events\Models\Announcement;
use App\Modules\Marriage\Enums\MarriageStatus;
use App\Modules\Marriage\Enums\VerificationStatus;
use App\Modules\Marriage\Livewire\Form as MarriageForm;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Marriage\Services\MarriageService;
use App\Modules\Registry\Services\RegistryService;
use App\Modules\Welfare\Enums\WelfareStatus;
use App\Modules\Welfare\Services\WelfareService;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->seed(ReferenceDataSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);

    $this->household = Household::factory()->create();
    $this->head = Resident::factory()->create(['household_id' => $this->household->id, 'relation_to_head' => RelationToHead::Head, 'gender' => 'male', 'date_of_birth' => '1970-01-01']);
    $this->household->update(['head_resident_id' => $this->head->id]);
});

function marriageDraft(array $nikah = []): MarriageApplication
{
    return app(MarriageService::class)->create(
        $nikah + ['nikah_date' => now()->subDay()->toDateString()],
        ['full_name' => 'Ahmed', 'date_of_birth' => '1995-03-01', 'father_name' => 'Yusuf', 'address' => 'Main road'],
        ['full_name' => 'Fathima', 'date_of_birth' => '1999-07-10', 'father_name' => 'Ibrahim', 'address' => 'Hill road', 'guardian_name' => 'Ibrahim'],
        [['full_name' => 'Witness A'], ['full_name' => ''], ['full_name' => 'Witness B']],
    );
}

it('runs a marriage application through the whole workflow', function () {
    Storage::fake('local');
    $service = app(MarriageService::class);
    $m = marriageDraft();

    expect($m->application_no)->toBe('MRG/'.now()->year.'/0001')
        ->and($m->witnesses()->count())->toBe(2);

    $service->transition($m, MarriageStatus::Submitted);
    $service->transition($m, MarriageStatus::UnderVerification);

    $doc = $service->addDocument($m->fresh(), UploadedFile::fake()->create('id.pdf', 50, 'application/pdf'), 'id_proof');
    expect(fn () => $service->transition($m->fresh(), MarriageStatus::Approved))->toThrow(BusinessRuleException::class);

    $service->verifyDocument($doc, VerificationStatus::Verified);
    $service->transition($m->fresh(), MarriageStatus::Approved);
    $done = $service->transition($m->fresh(), MarriageStatus::Completed);

    expect($done->status)->toBe(MarriageStatus::Completed)
        ->and($done->record_no)->toBe('JMR/'.now()->subDay()->year.'/0001')
        ->and($done->approved_by)->toBe($this->admin->id)
        ->and($service->isEditable($done))->toBeFalse();

    $this->get(route('jamaat.marriages.pdf', [$done, 'record']))->assertOk()->assertSee($done->record_no)->assertSee(__('marriages.disclaimer'));
});

it('refuses illegal marriage transitions', function () {
    $m = marriageDraft();

    app(MarriageService::class)->transition($m, MarriageStatus::Approved);
})->throws(BusinessRuleException::class);

it('blocks approval when a party is under the legal age', function () {
    $service = app(MarriageService::class);
    $m = $service->create(
        ['nikah_date' => now()->toDateString()],
        ['full_name' => 'Young', 'date_of_birth' => now()->subYears(19)->toDateString(), 'father_name' => 'F', 'address' => 'A'],
        ['full_name' => 'Bride', 'date_of_birth' => now()->subYears(20)->toDateString(), 'father_name' => 'F', 'address' => 'A', 'guardian_name' => 'F'],
    );
    $service->transition($m, MarriageStatus::Submitted);
    $service->transition($m->fresh(), MarriageStatus::UnderVerification);

    $service->transition($m->fresh(), MarriageStatus::Approved);
})->throws(BusinessRuleException::class);

it('does not print the record before completion', function () {
    $m = marriageDraft();

    $this->get(route('jamaat.marriages.pdf', [$m, 'record']))->assertNotFound();
    $this->get(route('jamaat.marriages.pdf', [$m, 'application']))->assertOk()->assertSee('Ahmed');
});

it('fills a marriage party from a picked resident', function () {
    $groom = Resident::factory()->create(['household_id' => $this->household->id, 'gender' => 'male', 'full_name' => 'Registered Groom', 'father_name' => 'Old Man', 'date_of_birth' => '1996-01-01']);

    Livewire::test(MarriageForm::class)
        ->set('groom.resident_id', $groom->id)
        ->assertSet('groom.full_name', 'Registered Groom')
        ->assertSet('groom.father_name', 'Old Man')
        ->set('groom.address', 'Somewhere')
        ->set('bride.full_name', 'Outside Bride')
        ->set('bride.date_of_birth', '2000-02-02')
        ->set('bride.father_name', 'Her Father')
        ->set('bride.address', 'Other village')
        ->set('bride.guardian_name', 'Her Father')
        ->call('save')
        ->assertHasNoErrors();

    $m = MarriageApplication::first();
    expect($m->groom->resident_id)->toBe($groom->id)
        ->and($m->groom->household_id)->toBe($this->household->id);
});

it('pays approved welfare through the accounts', function () {
    $tx = app(TransactionService::class);
    $zakat = Fund::where('code', 'ZAKAT')->first();
    $cash = FinancialAccount::create(['name' => 'Cash', 'type' => 'cash']);
    $tx->recordIncome(['financial_account_id' => $cash->id, 'income_category_id' => IncomeCategory::where('code', 'zakat_collection')->value('id'), 'amount' => '10000', 'transaction_date' => now()->toDateString()]);

    $service = app(WelfareService::class);
    $request = $service->create(['applicant_resident_id' => $this->head->id, 'category' => 'medical', 'requested_amount' => '3000', 'description' => 'Surgery costs', 'is_confidential' => true]);

    expect($request->request_no)->toBe('WLF/'.now()->year.'/0001')
        ->and($request->household_id)->toBe($this->household->id);

    $service->startVerification($request, 'Visited the family');
    expect(fn () => $service->approve($request->fresh(), '5000'))->toThrow(BusinessRuleException::class);
    $service->approve($request->fresh(), '2500');

    $pay = fn (string $amount) => $service->pay($request->fresh(), [
        'financial_account_id' => $cash->id, 'fund_id' => $zakat->id,
        'expense_category_id' => ExpenseCategory::where('code', 'community_welfare')->value('id'),
        'amount' => $amount, 'paid_on' => now()->toDateString(), 'payment_method' => 'cash',
    ]);

    $first = $pay('1000');
    expect($request->fresh()->status)->toBe(WelfareStatus::PartiallyPaid)
        ->and($first->transaction->status)->toBe(TransactionStatus::Posted)
        ->and($first->transaction->party_name)->toBeNull();

    expect(fn () => $pay('2000'))->toThrow(BusinessRuleException::class);

    $pay('1500');
    expect($request->fresh()->status)->toBe(WelfareStatus::Paid)
        ->and(app(LedgerQuery::class)->balance($cash->id, $zakat->id))->toBe('7500.00');

    $this->get(route('jamaat.accounts.transactions.show', $first->transaction))->assertOk()->assertSee($request->request_no);
});

it('hides confidential welfare from users without the permission', function () {
    $request = app(WelfareService::class)->create(['applicant_resident_id' => $this->head->id, 'category' => 'financial', 'requested_amount' => '100', 'description' => 'Private matter', 'is_confidential' => true]);

    // Permissions come from the role, so take the permission away from the role itself.
    Role::findByName('jamaat_admin')->revokePermissionTo('welfare.confidential');
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $limited = User::factory()->admin()->create();

    expect($limited->can('welfare.confidential'))->toBeFalse();

    $this->actingAs($limited)->get(route('jamaat.welfare.show', $request))->assertForbidden();
    $this->actingAs($limited)->get(route('jamaat.welfare.index'))->assertDontSee($request->request_no);
});

it('registers a birth as a new household member', function () {
    $mother = Resident::factory()->create(['household_id' => $this->household->id, 'gender' => 'female', 'date_of_birth' => '1980-01-01']);

    $record = app(RegistryService::class)->registerBirth(
        ['full_name' => 'Baby Aisha', 'gender' => 'female', 'date_of_birth' => now()->subDays(3)->toDateString(), 'relation_to_head' => 'daughter'],
        ['household_id' => $this->household->id, 'father_id' => $this->head->id, 'mother_id' => $mother->id, 'registered_on' => now()->toDateString()],
    );

    $child = $record->child;
    expect($record->registration_no)->toStartWith('BR/')
        ->and($child->household_id)->toBe($this->household->id)
        ->and($child->father_id)->toBe($this->head->id)
        ->and($child->mother_name)->toBe($mother->full_name)
        ->and($child->is_member)->toBeTrue();
});

it('registers a death, marks the person deceased and frees the head slot', function () {
    $registry = app(RegistryService::class);
    ['record' => $record, 'wasHead' => $wasHead] = $registry->registerDeath($this->head, ['date_of_death' => now()->toDateString(), 'registered_on' => now()->toDateString()]);

    expect($wasHead)->toBeTrue()
        ->and($record->registration_no)->toStartWith('DR/')
        ->and($this->head->fresh()->status)->toBe(ResidentStatus::Deceased)
        ->and($this->household->fresh()->head_resident_id)->toBeNull();

    expect(fn () => $registry->registerDeath($this->head->fresh(), ['date_of_death' => now()->toDateString(), 'registered_on' => now()->toDateString()]))
        ->toThrow(BusinessRuleException::class);
});

it('manages events and announcements', function () {
    Livewire::test(Events::class)
        ->call('create')
        ->set('form.title', 'Milad programme')
        ->set('form.date', now()->addWeek()->toDateString())
        ->set('form.start_time', '19:00')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Milad programme');

    Livewire::test(Announcements::class)
        ->call('create')
        ->set('form.title', 'Eid prayer time')
        ->set('form.body', 'Eid prayer at 7:30 AM in the main hall.')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Eid prayer time');

    expect(Announcement::query()->visibleTo(AnnouncementAudience::Teachers)->count())->toBe(1);
});
