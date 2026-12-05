<?php

use App\Core\Audit\AuditLog;
use App\Models\User;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Enums\ResidentHistoryEvent;
use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Community\Livewire\Residents\Form;
use App\Modules\Community\Livewire\Residents\Index;
use App\Modules\Community\Livewire\Residents\Show;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
    $this->household = Household::factory()->create();
});

it('registers a member with history and a photo', function () {
    Storage::fake('local');

    Livewire::test(Form::class)
        ->set('household_id', $this->household->id)
        ->set('relation_to_head', 'son')
        ->set('full_name', 'Muhammed  Ali ')
        ->set('gender', 'male')
        ->set('date_of_birth', '2010-05-01')
        ->set('photo', UploadedFile::fake()->image('p.jpg', 200, 200))
        ->call('save')
        ->assertHasNoErrors();

    $resident = Resident::sole();

    expect($resident->full_name)->toBe('Muhammed Ali')
        ->and($resident->is_member)->toBeTrue()
        ->and($resident->photo)->not->toBeNull()
        ->and($resident->history()->first()->event)->toBe(ResidentHistoryEvent::Registered);
    Storage::disk('local')->assertExists($resident->photo->path);
});

it('warns about possible duplicates and records the override', function () {
    Resident::factory()->create(['household_id' => $this->household->id, 'full_name' => 'Fathima Beevi', 'date_of_birth' => '1990-01-01']);

    $component = Livewire::test(Form::class)
        ->set('household_id', $this->household->id)
        ->set('full_name', 'fathima  beevi')
        ->set('gender', 'female')
        ->set('date_of_birth', '1990-01-01')
        ->call('save')
        ->assertNoRedirect();

    expect($component->get('duplicates'))->toHaveCount(1)
        ->and(Resident::count())->toBe(1);

    $component->set('confirmNotDuplicate', true)->set('household_id', Household::factory()->create()->id)->call('save')->assertRedirect();

    expect(Resident::count())->toBe(2)
        ->and(AuditLog::where('event', 'duplicate_overridden')->exists())->toBeTrue();
});

it('transfers a head of household and frees the head slot', function () {
    $resident = Resident::factory()->create(['household_id' => $this->household->id, 'relation_to_head' => RelationToHead::Head]);
    $this->household->update(['head_resident_id' => $resident->id]);
    $other = Household::factory()->create();

    Livewire::test(Show::class, ['resident' => $resident])
        ->set('transferHouseholdId', $other->id)
        ->set('transferRelation', 'spouse')
        ->call('transfer')
        ->assertHasNoErrors();

    expect($resident->fresh()->household_id)->toBe($other->id)
        ->and($this->household->fresh()->head_resident_id)->toBeNull()
        ->and($resident->history()->where('event', 'transferred')->exists())->toBeTrue();
});

it('changes status but never to deceased', function () {
    $resident = Resident::factory()->create(['household_id' => $this->household->id]);

    Livewire::test(Show::class, ['resident' => $resident])
        ->set('newStatus', 'deceased')
        ->call('changeStatus')
        ->assertHasErrors('newStatus');

    Livewire::test(Show::class, ['resident' => $resident])
        ->set('newStatus', 'relocated')
        ->call('changeStatus')
        ->assertHasNoErrors();

    expect($resident->fresh()->status)->toBe(ResidentStatus::Relocated);
});

it('filters residents by gender and age', function () {
    Resident::factory()->create(['full_name' => 'Young Boy', 'gender' => 'male', 'date_of_birth' => now()->subYears(10), 'household_id' => $this->household->id]);
    Resident::factory()->create(['full_name' => 'Old Man', 'gender' => 'male', 'date_of_birth' => now()->subYears(70), 'household_id' => $this->household->id]);
    Resident::factory()->create(['full_name' => 'Young Girl', 'gender' => 'female', 'date_of_birth' => now()->subYears(10), 'household_id' => $this->household->id]);

    Livewire::test(Index::class)
        ->set('gender', 'male')
        ->set('ageMax', '18')
        ->assertSee('Young Boy')
        ->assertDontSee('Old Man')
        ->assertDontSee('Young Girl');
});

it('looks up households and residents for pickers', function () {
    $resident = Resident::factory()->create(['full_name' => 'Searchable Person', 'household_id' => $this->household->id]);

    $component = Livewire::test(Form::class);
    expect($component->instance()->lookupResidents('Searchable'))->toHaveCount(1)
        ->and($component->instance()->lookupHouseholds($this->household->code))->toHaveCount(1);
});

it('serves resident documents only to admins', function () {
    Storage::fake('local');
    $resident = Resident::factory()->create(['household_id' => $this->household->id]);

    Livewire::test(Show::class, ['resident' => $resident])
        ->set('documentType', 'id_proof')
        ->set('document', UploadedFile::fake()->create('id.pdf', 100, 'application/pdf'))
        ->call('uploadDocument')
        ->assertHasNoErrors();

    $file = $resident->documents()->sole();
    $this->get(route('files.show', $file))->assertOk();

    $teacher = User::factory()->teacher()->create();
    $this->actingAs($teacher)->get(route('files.show', $file))->assertNotFound();
});
