<?php

use App\Core\Sequences\SequenceGenerator;
use App\Core\Support\Text\TextNormalizer;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\FinancialYear;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Finder\Finder;

/**
 * Every Eloquent model in app/ — discovered from the filesystem so new models are covered automatically.
 *
 * @return list<class-string<Model>>
 */
function allModelClasses(): array
{
    $classes = [];

    foreach ((new Finder)->files()->in(app_path())->name('*.php') as $file) {
        $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

        if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
            $classes[] = $class;
        }
    }

    return $classes;
}

it('discovers all domain models', function () {
    expect(count(allModelClasses()))->toBeGreaterThanOrEqual(45);
});

it('maps every model to an existing table', function () {
    foreach (allModelClasses() as $class) {
        $table = (new $class)->getTable();
        expect(DB::getSchemaBuilder()->hasTable($table))->toBeTrue("{$class} → missing table {$table}");
    }
});

it('runs every relationship query without SQL errors', function () {
    $checked = 0;

    foreach (allModelClasses() as $class) {
        $model = new $class;
        $reflection = new ReflectionClass($class);

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $type = $method->getReturnType();

            if ($method->getNumberOfParameters() > 0 || ! $type instanceof ReflectionNamedType || ! is_subclass_of($type->getName(), Relation::class)) {
                continue;
            }

            // morphTo() has no target table until a type is known — nothing to query on an empty model.
            if ($type->getName() === MorphTo::class) {
                continue;
            }

            $relation = $model->{$method->getName()}();

            try {
                $relation->getQuery()->limit(1)->get();
            } catch (QueryException $e) {
                $this->fail("{$class}::{$method->getName()}() → {$e->getMessage()}");
            }

            $checked++;
        }
    }

    expect($checked)->toBeGreaterThan(100);
});

it('rejects a Jamaat member without a household (CHECK constraint)', function () {
    expect(fn () => Resident::factory()->create(['household_id' => null, 'is_member' => true]))
        ->toThrow(QueryException::class);
});

it('allows a non-member person without a household', function () {
    $person = Resident::factory()->nonMember()->create();

    expect($person->is_member)->toBeFalse()->and($person->household_id)->toBeNull();
});

it('normalises Malayalam chillu sequences and builds a search key', function () {
    $oldStyle = "\u{0D2E}\u{0D41}\u{0D39}\u{0D2E}\u{0D4D}\u{0D2E}\u{0D26}\u{0D4D}\u{200D}"; // മുഹമ്മദ്‍ (ZWJ form)

    expect(TextNormalizer::clean('  Muhammed   Ali '))->toBe('Muhammed Ali')
        ->and(TextNormalizer::searchKey('Muhammed  ALI'))->toBe('muhammed ali')
        ->and(TextNormalizer::clean("\u{0D28}\u{0D4D}\u{200D}"))->toBe("\u{0D7B}")
        ->and(TextNormalizer::searchKey($oldStyle))->not->toContain("\u{200D}");

    $resident = Resident::factory()->create(['full_name' => '  Fathima   Beevi ']);
    expect($resident->full_name)->toBe('Fathima Beevi')->and($resident->name_normalized)->toBe('fathima beevi');
});

it('generates gap-free sequential numbers', function () {
    $generator = app(SequenceGenerator::class);

    expect($generator->next('test-seq', 'HH-'))->toBe('HH-00001')
        ->and($generator->next('test-seq', 'HH-'))->toBe('HH-00002');

    // A rolled-back business transaction must not consume a number.
    try {
        DB::transaction(function () use ($generator) {
            $generator->next('test-seq', 'HH-');
            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
    }

    expect($generator->next('test-seq', 'HH-'))->toBe('HH-00003');
});

it('refuses to edit a posted transaction', function () {
    $household = Household::factory()->create();
    $fund = Fund::create(['code' => 'GEN', 'name' => ['en' => 'General'], 'type' => 'general']);
    $account = FinancialAccount::create(['name' => 'Cash', 'type' => 'cash']);
    $year = FinancialYear::create(['label' => '2026-27', 'starts_on' => '2026-04-01', 'ends_on' => '2027-03-31']);
    $category = IncomeCategory::create(['code' => 'don', 'name' => ['en' => 'Donation'], 'default_fund_id' => $fund->id]);

    $txn = Transaction::create([
        'financial_year_id' => $year->id, 'type' => 'income', 'status' => TransactionStatus::Posted,
        'transaction_date' => '2026-11-01', 'amount' => 500, 'financial_account_id' => $account->id,
        'fund_id' => $fund->id, 'income_category_id' => $category->id, 'payment_method' => 'cash',
        'household_id' => $household->id, 'description' => 'Test',
    ]);

    expect(fn () => $txn->update(['amount' => 900]))->toThrow(LogicException::class)
        ->and(fn () => $txn->delete())->toThrow(LogicException::class);
});
