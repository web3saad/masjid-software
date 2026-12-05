<?php

use App\Models\User;
use App\Modules\Community\Enums\HouseholdStatus;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Livewire\Households\Form;
use App\Modules\Community\Livewire\Households\Index;
use App\Modules\Community\Livewire\Households\Show;
use App\Modules\Community\Models\Area;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
    $this->area = Area::factory()->create();
});

it('registers a household together with its head', function () {
    Livewire::test(Form::class)
        ->set('house_name', 'Baitul Noor')
        ->set('address_line', 'Main Road')
        ->set('area_id', $this->area->id)
        ->set('mobile', '9876543210')
        ->set('monthly_contribution', '200')
        ->set('head_name', 'Abdul Rahman')
        ->set('head_gender', 'male')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $household = Household::with('head')->sole();

    expect($household->code)->toBe('HH-00001')
        ->and($household->head->full_name)->toBe('Abdul Rahman')
        ->and($household->head->relation_to_head)->toBe(RelationToHead::Head)
        ->and($household->head->code)->toBe('RES-000001')
        ->and($household->monthly_contribution)->toBe('200.00');
});

it('validates the household form', function () {
    Livewire::test(Form::class)
        ->set('address_line', '')
        ->set('mobile', '12345')
        ->set('pin_code', 'abc')
        ->set('head_name', '')
        ->call('save')
        ->assertHasErrors(['address_line', 'area_id', 'mobile', 'pin_code', 'head_name']);
});

it('lists and searches households', function () {
    Household::factory()->create(['house_name' => 'Rahmath Manzil', 'area_id' => $this->area->id]);
    Household::factory()->create(['house_name' => 'Other House']);

    Livewire::test(Index::class)
        ->set('search', 'Rahmath')
        ->assertSee('Rahmath Manzil')
        ->assertDontSee('Other House');
});

it('changes the head and refuses to archive a household with living members', function () {
    $household = Household::factory()->create();
    $a = Resident::factory()->create(['household_id' => $household->id, 'relation_to_head' => RelationToHead::Head]);
    $b = Resident::factory()->create(['household_id' => $household->id, 'relation_to_head' => RelationToHead::Son]);
    $household->update(['head_resident_id' => $a->id]);

    Livewire::test(Show::class, ['household' => $household])
        ->set('newHeadId', $b->id)
        ->call('changeHead');

    expect($household->fresh()->head_resident_id)->toBe($b->id)
        ->and($a->fresh()->relation_to_head)->toBe(RelationToHead::Other);

    Livewire::test(Show::class, ['household' => $household])
        ->set('archiveReason', 'Family moved away')
        ->call('archive');

    expect($household->fresh()->status)->toBe(HouseholdStatus::Active);
});

it('exports households as CSV', function () {
    Household::factory()->create(['house_name' => 'Export House']);

    Livewire::test(Index::class)->call('export')->assertFileDownloaded();
});
