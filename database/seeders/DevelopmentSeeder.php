<?php

namespace Database\Seeders;

use App\Core\Auth\Role;
use App\Core\Sequences\NumberSequence;
use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Accounting\Enums\PaymentMethod;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Accounting\Models\ContributionAllocation;
use App\Modules\Accounting\Models\ContributionDue;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\FinancialYear;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Models\LedgerEntry;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Accounting\Services\CollectionService;
use App\Modules\Accounting\Services\ContributionDueService;
use App\Modules\Accounting\Services\PaymentCollector;
use App\Modules\Community\Enums\Gender;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Models\Area;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Events\Models\Announcement;
use App\Modules\Events\Models\Event;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\ClassSubject;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\GradeScale;
use App\Modules\Madrasa\Academics\Models\MadrasaClass;
use App\Modules\Madrasa\Academics\Models\Subject;
use App\Modules\Madrasa\Attendance\Models\Attendance;
use App\Modules\Madrasa\Attendance\Models\AttendanceSheet;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Models\ExaminationSubject;
use App\Modules\Madrasa\Examinations\Models\Mark;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Models\TeacherClassAssignment;
use App\Modules\Madrasa\Teachers\Models\TeacherSubjectAssignment;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Models\Plan;
use App\Modules\Welfare\Models\WelfareRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * SAMPLE DATA FOR DEVELOPMENT AND TESTING ONLY. Refuses to run in production.
 *
 *   php artisan migrate:fresh --seed && php artisan db:seed --class=DevelopmentSeeder
 *
 * Sign in as admin / Admin@12345 or teacher / Teacher@12345.
 */
class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DevelopmentSeeder must never run in production.');
        }

        $this->call(DatabaseSeeder::class);

        // Everything below belongs to one demo masjid.
        $masjid = Masjid::query()->firstOrCreate(['name' => 'Demo Jamaat'], [
            'city' => 'Mangaluru', 'state' => 'Karnataka', 'contact_name' => 'Demo Admin', 'contact_phone' => '9000000000',
            'plan_id' => Plan::query()->value('id'), 'status' => MasjidStatus::Active, 'paid_until' => null,
        ]);
        app(Tenancy::class)->set($masjid);
        $this->call(ReferenceDataSeeder::class);

        $this->seedMasjid($masjid);

        $this->command?->info('Development data ready. Sign in with admin / Admin@12345 or teacher / Teacher@12345');
    }

    private const SURNAMES = ['Khan', 'Shaikh', 'Ansari', 'Qureshi', 'Siddiqui', 'Mulla', 'Bhatkal', 'Sayyed', 'Pathan', 'Hussain', 'Kazi', 'Nadaf', 'Mukri', 'Saqafi'];

    private const MALE_NAMES = ['Abdul', 'Mohammed', 'Ibrahim', 'Yusuf', 'Ismail', 'Hamza', 'Ahmed', 'Zakariya', 'Ayaan', 'Bilal', 'Salman', 'Farhan', 'Umar', 'Rashid'];

    private const FEMALE_NAMES = ['Fatima', 'Aisha', 'Zainab', 'Maryam', 'Khadija', 'Ruqayya', 'Sumayya', 'Hafsa', 'Safiya', 'Asma', 'Naseema', 'Raheela', 'Shabana', 'Ayesha'];

    private const STREETS = ['Masjid Road', 'Main Bazaar', 'Hill View Lane', 'Market Street', 'Church Road', 'Station Road'];

    private string $teacherUsername = 'teacher';

    private string $secondTeacherUsername = 'yusuf';

    /** One of the list, chosen with the seeded generator so sample data is repeatable (and needs no faker in production). */
    private function pick(array $list): string
    {
        return $list[mt_rand(0, count($list) - 1)];
    }

    private function digits(int $n): string
    {
        return implode('', array_map(fn () => mt_rand(0, 9), range(1, $n)));
    }

    /**
     * Fills one masjid with sample families, accounts, records and a madrasa, as that masjid.
     * Used by the `app:sample-data` command so a registered masjid can be tried out with realistic data.
     * Its reference data (funds, categories, subjects) must already exist, as it does after registration.
     *
     * @param  User|null  $admin  the signed-in author of the records; the sample administrator is created when omitted
     */
    public function seedMasjid(Masjid $masjid, ?User $admin = null, string $teacherUsername = 'teacher', string $secondTeacherUsername = 'yusuf'): void
    {
        mt_srand(1447);
        $this->teacherUsername = $teacherUsername;
        $this->secondTeacherUsername = $secondTeacherUsername;

        app(Tenancy::class)->run($masjid, function () use ($admin): void {
            DB::transaction(function () use ($admin): void {
                $admin ??= $this->user('Jamaat Administrator', 'admin', 'Admin@12345', Role::JamaatAdmin);
                auth()->setUser($admin); // so created_by / audit entries have an author (no login event)

                $households = $this->community();
                $this->accounts($households);
                $this->jamaatRecords($households);
                $this->madrasa($households);
                $this->collections();

                auth()->forgetUser();
            });
        });
    }

    private function user(string $name, string $username, string $password, Role $role): User
    {
        $user = User::query()->updateOrCreate(['username' => $username], [
            'name' => $name,
            'email' => $username.'@example.test',
            'password' => $password,
            'locale' => 'en',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $user->syncRoles([$role->value]);

        return $user;
    }

    /**
     * Monthly dues for the last three months (settled by the sample payments), and one special
     * collection with some households paid. Also used on its own for a masjid that already has
     * sample data (`app:sample-data --collections`).
     */
    public function seedCollections(Masjid $masjid, User $admin): void
    {
        mt_srand(1448);

        app(Tenancy::class)->run($masjid, function () use ($admin): void {
            DB::transaction(function () use ($admin): void {
                auth()->setUser($admin);
                $this->collections();
                auth()->forgetUser();
            });
        });
    }

    private function collections(): void
    {
        $this->syncVoucherSequences();

        // Monthly dues, matched against the monthly payments the sample data already holds.
        $category = IncomeCategory::query()->where('is_contribution', true)->value('id');
        $dues = app(ContributionDueService::class);

        for ($m = 2; $m >= 0; $m--) {
            $month = CarbonImmutable::today()->subMonthsNoOverflow($m)->startOfMonth();
            $dues->generate($month);

            ContributionDue::query()->whereDate('period', $month->toDateString())->whereIn('status', [DueStatus::Due, DueStatus::Partial])->get()
                ->each(function (ContributionDue $due) use ($month, $category): void {
                    Transaction::query()
                        ->where('household_id', $due->household_id)->where('income_category_id', $category)
                        ->where('status', TransactionStatus::Posted)
                        ->whereBetween('transaction_date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
                        ->whereDoesntHave('contributionAllocations')
                        ->get()
                        ->each(function (Transaction $txn) use ($due): void {
                            $take = min((float) $txn->amount, (float) $due->amount_due - (float) $due->amount_paid);
                            if ($take <= 0) {
                                return;
                            }
                            ContributionAllocation::create(['contribution_due_id' => $due->id, 'transaction_id' => $txn->id, 'amount' => $take]);
                            $paid = (float) $due->amount_paid + $take;
                            $due->update(['amount_paid' => $paid, 'status' => $paid >= (float) $due->amount_due ? DueStatus::Paid : DueStatus::Partial]);
                        });
                });
        }

        // A few pending households were already reminded.
        ContributionDue::query()->whereIn('status', [DueStatus::Due])->inRandomOrder()->limit(3)->update(['last_reminded_at' => now()->subDays(2)]);

        // A special collection: same amount for everyone, a few households with their own amount, some paid.
        $categoryId = IncomeCategory::query()->where('code', 'other_contribution')->value('id')
            ?? IncomeCategory::query()->where('is_contribution', false)->value('id');
        $collection = app(CollectionService::class)->create([
            'name' => 'Masjid renovation fund',
            'description' => 'New roof and wudu area before Ramadan.',
            'income_category_id' => $categoryId,
            'default_amount' => 1000,
            'due_date' => CarbonImmutable::today()->addDays(30)->toDateString(),
        ]);

        $account = FinancialAccount::query()->where('type', 'cash')->value('id');
        $collector = app(PaymentCollector::class);

        foreach ($collection->dues()->orderBy('id')->get() as $i => $due) {
            if ($i % 5 === 1) {
                app(CollectionService::class)->setAmount($due, '500'); // smaller families give less
                $due->refresh();
            }
            if ($account && $i % 3 !== 2) {
                $amount = $i % 4 === 3 ? (string) ((float) $due->amount_due / 2) : (string) $due->amount_due;
                $collector->forCollection($due->fresh(), [
                    'amount' => $amount, 'transaction_date' => CarbonImmutable::today()->subDays(mt_rand(0, 6))->toDateString(),
                    'payment_method' => $i % 2 ? 'upi' : 'cash', 'financial_account_id' => $account,
                ]);
            }
        }
    }

    /** The sample receipts are numbered directly, so the number counters must continue after them. */
    private function syncVoucherSequences(): void
    {
        $max = [];
        foreach (Transaction::query()->whereNotNull('voucher_no')->pluck('voucher_no') as $no) {
            if (preg_match('#^([A-Z]+)/([^/]+)/(\d+)$#', $no, $m)) {
                $key = "voucher.{$m[1]}.{$m[2]}";
                $max[$key] = max($max[$key] ?? 0, (int) $m[3]);
            }
        }

        foreach ($max as $key => $last) {
            [, $prefix, $label] = explode('.', $key, 3);
            $sequence = NumberSequence::query()->firstOrNew(['key' => $key], ['prefix' => "{$prefix}/{$label}/", 'padding' => 5, 'next_value' => 1]);
            $sequence->next_value = max((int) $sequence->next_value, $last + 1);
            $sequence->save();
        }
    }

    /** @return list<Household> */
    private function community(): array
    {
        $areas = collect([
            ['en' => 'Main Bazaar', 'kn' => 'ಮುಖ್ಯ ಬಜಾರ್', 'ml' => 'മെയിൻ ബസാർ'],
            ['en' => 'Masjid Road', 'kn' => 'ಮಸೀದಿ ರಸ್ತೆ', 'ml' => 'മസ്ജിദ് റോഡ്'],
            ['en' => 'Hill View', 'kn' => 'ಹಿಲ್ ವ್ಯೂ', 'ml' => 'ഹിൽ വ്യൂ'],
        ])->map(fn ($name, $i) => Area::create(['name' => $name, 'code' => 'A'.($i + 1), 'sort_order' => $i]));

        $households = [];
        $residentNo = 1;

        for ($h = 1; $h <= 24; $h++) {
            $household = Household::create([
                'code' => sprintf('HH-%05d', $h),
                'house_name' => $this->pick(self::SURNAMES).' Manzil',
                'house_number' => (string) (100 + $h),
                'address_line' => mt_rand(1, 99).', '.$this->pick(self::STREETS),
                'area_id' => $areas->random()->id,
                'mobile' => '9'.$this->digits(9),
                'registration_date' => CarbonImmutable::today()->subDays(mt_rand(5, 1500)),
                'status' => $h === 24 ? 'inactive' : 'active',
                'monthly_contribution' => [100, 150, 200][mt_rand(0, 2)],
            ]);

            $members = [
                [RelationToHead::Head, Gender::Male, mt_rand(35, 70)],
                [RelationToHead::Spouse, Gender::Female, mt_rand(30, 60)],
                [RelationToHead::Son, Gender::Male, mt_rand(6, 14)],
                [RelationToHead::Daughter, Gender::Female, mt_rand(6, 14)],
            ];
            if ($h % 3 === 0) {
                $members[] = [RelationToHead::Son, Gender::Male, mt_rand(6, 13)];
            }

            $lastName = $this->pick(self::SURNAMES);
            foreach ($members as [$relation, $gender, $age]) {
                $first = $gender === Gender::Male ? $this->pick(self::MALE_NAMES) : $this->pick(self::FEMALE_NAMES);
                $resident = Resident::create([
                    'code' => sprintf('RES-%06d', $residentNo++),
                    'household_id' => $household->id,
                    'relation_to_head' => $relation,
                    'full_name' => "{$first} {$lastName}",
                    'gender' => $gender,
                    'date_of_birth' => CarbonImmutable::today()->subYears($age)->subDays(mt_rand(0, 300)),
                    'father_name' => $this->pick(self::MALE_NAMES).' '.$lastName,
                    'mobile' => $relation === RelationToHead::Head ? $household->mobile : null,
                    'registration_date' => CarbonImmutable::today()->subDays(mt_rand(0, 400)),
                    'status' => 'active',
                ]);

                if ($relation === RelationToHead::Head) {
                    $household->update(['head_resident_id' => $resident->id]);
                }
            }

            $households[] = $household;
        }

        return $households;
    }

    /** @param list<Household> $households */
    private function accounts(array $households): void
    {
        $today = CarbonImmutable::today();
        $years = [];
        for ($y = 1; $y >= 0; $y--) {
            $start = $today->month >= 4 ? $today->setDate($today->year - $y, 4, 1) : $today->setDate($today->year - 1 - $y, 4, 1);
            $years[] = FinancialYear::create([
                'label' => $start->format('Y').'-'.$start->addYear()->format('y'),
                'starts_on' => $start,
                'ends_on' => $start->addYear()->subDay(),
            ]);
        }

        $cash = FinancialAccount::create(['name' => 'Cash box', 'type' => 'cash']);
        $bank = FinancialAccount::create(['name' => 'Bank account', 'type' => 'bank', 'bank_name' => 'Sample Bank', 'account_number_last4' => '4321']);
        $general = Fund::where('code', 'GENERAL')->first();
        $zakat = Fund::where('code', 'ZAKAT')->first();
        $categories = IncomeCategory::all()->keyBy('code');
        $expenseCategories = ExpenseCategory::all()->keyBy('code');

        $voucher = 1;
        $post = function (array $data) use (&$voucher, $years) {
            $year = collect($years)->first(fn ($fy) => $data['transaction_date']->betweenIncluded($fy->starts_on, $fy->ends_on)) ?? end($years);
            $prefix = $data['type'] === TransactionType::Income ? 'RCP' : ($data['type'] === TransactionType::Expense ? 'VCH' : 'OPN');
            $txn = Transaction::create($data + [
                'financial_year_id' => $year->id,
                'voucher_no' => sprintf('%s/%s/%05d', $prefix, $year->label, $voucher++),
                'status' => TransactionStatus::Posted,
                'posted_at' => now(),
                'payment_method' => $data['payment_method'] ?? PaymentMethod::Cash,
            ]);
            $sign = $data['type'] === TransactionType::Expense ? -1 : 1;
            LedgerEntry::create([
                'transaction_id' => $txn->id,
                'financial_account_id' => $txn->financial_account_id,
                'fund_id' => $txn->fund_id,
                'entry_date' => $txn->transaction_date,
                'amount' => $sign * (float) $txn->amount,
            ]);
        };

        $openingDate = $years[0]->starts_on;
        $post(['type' => TransactionType::OpeningBalance, 'transaction_date' => $openingDate, 'amount' => 85000, 'financial_account_id' => $bank->id, 'fund_id' => $general->id, 'description' => 'Opening balance', 'payment_method' => PaymentMethod::BankTransfer]);
        $post(['type' => TransactionType::OpeningBalance, 'transaction_date' => $openingDate, 'amount' => 30000, 'financial_account_id' => $bank->id, 'fund_id' => $zakat->id, 'description' => 'Opening balance', 'payment_method' => PaymentMethod::BankTransfer]);

        for ($m = 13; $m >= 0; $m--) {
            $month = $today->subMonthsNoOverflow($m)->startOfMonth();
            $lastDay = $m === 0 ? $today->day : $month->daysInMonth;

            foreach (array_slice($households, 0, mt_rand(14, 22)) as $household) {
                $post([
                    'type' => TransactionType::Income, 'transaction_date' => $month->addDays(mt_rand(0, $lastDay - 1)),
                    'amount' => $household->monthly_contribution, 'financial_account_id' => $cash->id, 'fund_id' => $general->id,
                    'income_category_id' => $categories['monthly_contribution']->id, 'household_id' => $household->id,
                    'description' => 'Monthly contribution '.$month->format('M Y'),
                ]);
            }

            $post(['type' => TransactionType::Income, 'transaction_date' => $month->addDays(mt_rand(0, $lastDay - 1)), 'amount' => mt_rand(20, 80) * 100, 'financial_account_id' => $cash->id, 'fund_id' => $general->id, 'income_category_id' => $categories['general_donation']->id, 'description' => 'Friday collection']);
            $post(['type' => TransactionType::Expense, 'transaction_date' => $month->addDays(min(4, $lastDay - 1)), 'amount' => 18000, 'financial_account_id' => $bank->id, 'fund_id' => $general->id, 'expense_category_id' => $expenseCategories['salaries']->id, 'description' => 'Imam and Mu\'adhin salary', 'payment_method' => PaymentMethod::BankTransfer]);
            $post(['type' => TransactionType::Expense, 'transaction_date' => $month->addDays(min(9, $lastDay - 1)), 'amount' => mt_rand(25, 45) * 100, 'financial_account_id' => $cash->id, 'fund_id' => $general->id, 'expense_category_id' => $expenseCategories['electricity']->id, 'description' => 'Electricity bill']);

            if ($m % 4 === 0) {
                $post(['type' => TransactionType::Income, 'transaction_date' => $month->addDays(min(14, $lastDay - 1)), 'amount' => mt_rand(100, 250) * 100, 'financial_account_id' => $bank->id, 'fund_id' => $zakat->id, 'income_category_id' => $categories['zakat_collection']->id, 'description' => 'Zakat collection', 'payment_method' => PaymentMethod::Upi]);
                $post(['type' => TransactionType::Expense, 'transaction_date' => $month->addDays(min(20, $lastDay - 1)), 'amount' => mt_rand(50, 120) * 100, 'financial_account_id' => $bank->id, 'fund_id' => $zakat->id, 'expense_category_id' => $expenseCategories['community_welfare']->id, 'description' => 'Zakat distribution', 'payment_method' => PaymentMethod::BankTransfer]);
            }
        }

        // Two expenses waiting for approval.
        foreach ([[$expenseCategories['repairs'], 7500, 'Roof repair'], [$expenseCategories['maintenance'], 2300, 'Wudu area cleaning']] as [$category, $amount, $description]) {
            Transaction::create([
                'financial_year_id' => end($years)->id, 'type' => TransactionType::Expense, 'status' => TransactionStatus::PendingApproval,
                'transaction_date' => $today, 'amount' => $amount, 'financial_account_id' => $cash->id, 'fund_id' => $general->id,
                'expense_category_id' => $category->id, 'payment_method' => PaymentMethod::Cash, 'description' => $description, 'submitted_at' => now(),
            ]);
        }
    }

    /** @param list<Household> $households */
    private function jamaatRecords(array $households): void
    {
        MarriageApplication::create(['application_no' => 'MRG/'.now()->year.'/0001', 'status' => 'under_verification', 'nikah_date' => now()->addWeeks(3), 'venue' => 'Juma Masjid']);
        MarriageApplication::create(['application_no' => 'MRG/'.now()->year.'/0002', 'status' => 'submitted', 'nikah_date' => now()->addWeeks(6)]);

        $applicant = $households[5]->head;
        WelfareRequest::create([
            'request_no' => 'WLF/'.now()->year.'/0001', 'applicant_resident_id' => $applicant->id, 'household_id' => $households[5]->id,
            'category' => 'medical', 'requested_amount' => 15000, 'description' => 'Hospital treatment support', 'status' => 'submitted',
        ]);

        Event::create(['title' => 'Milad gathering', 'category' => 'religious', 'starts_at' => now()->addDays(5)->setTime(19, 0), 'venue' => 'Masjid hall']);
        Event::create(['title' => 'Jamaat general body meeting', 'category' => 'meeting', 'starts_at' => now()->addDays(12)->setTime(16, 30), 'venue' => 'Madrasa building']);
        Event::create(['title' => 'Madrasa annual day', 'category' => 'madrasa', 'starts_at' => now()->addDays(25)->startOfDay(), 'is_all_day' => true]);

        Announcement::create(['title' => 'Half-yearly exam timetable', 'body' => 'Marks entry opens after the last exam. Please complete entry within one week.', 'audience' => 'teachers', 'is_pinned' => true, 'published_at' => now()->subDay()]);
        Announcement::create(['title' => 'Staff meeting on Saturday', 'body' => 'All teachers please attend the meeting after Asr prayer.', 'audience' => 'all', 'published_at' => now()->subHours(3)]);
    }

    /** @param list<Household> $households */
    private function madrasa(array $households): void
    {
        $today = CarbonImmutable::today();
        $start = $today->month >= 6 ? $today->setDate($today->year, 6, 1) : $today->setDate($today->year - 1, 6, 1);
        $year = AcademicYear::create([
            'name' => $start->format('Y').'-'.$start->addYear()->format('Y'),
            'starts_on' => $start, 'ends_on' => $start->addYear()->subDay(), 'is_current' => true, 'status' => 'active',
        ]);

        $classNames = [
            1 => ['en' => 'Class 1', 'kn' => 'ತರಗತಿ 1', 'ml' => 'ക്ലാസ് 1'],
            2 => ['en' => 'Class 2', 'kn' => 'ತರಗತಿ 2', 'ml' => 'ക്ലാസ് 2'],
            3 => ['en' => 'Class 3', 'kn' => 'ತರಗತಿ 3', 'ml' => 'ക്ലാസ് 3'],
        ];
        $subjects = Subject::query()->whereIn('code', ['QURAN', 'ARABIC', 'FIQH', 'AKHLAQ'])->get();

        $divisions = [];
        foreach ($classNames as $level => $name) {
            $class = MadrasaClass::create(['name' => $name, 'level' => $level]);
            foreach ($level === 1 ? ['A', 'B'] : ['A'] as $divisionName) {
                $divisions[] = Division::create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'name' => $divisionName, 'capacity' => 30]);
            }
            foreach ($subjects as $i => $subject) {
                ClassSubject::create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'subject_id' => $subject->id, 'max_marks' => 50, 'pass_marks' => 18, 'sort_order' => $i]);
            }
        }

        // Teachers: personal details in residents (non-members), logins in users.
        $teacherUser = $this->user('Ustad Abdul Rahman', $this->teacherUsername, 'Teacher@12345', Role::Teacher);
        $secondUser = $this->user('Ustad Yusuf Ali', $this->secondTeacherUsername, 'Teacher@12345', Role::Teacher);
        $teachers = [];
        foreach ([[$teacherUser, 'Abdul Rahman Saqafi'], [$secondUser, 'Yusuf Ali Faizy']] as $i => [$user, $fullName]) {
            $person = Resident::create([
                'code' => sprintf('RES-T%05d', $i + 1), 'is_member' => false, 'full_name' => $fullName, 'gender' => Gender::Male,
                'date_of_birth' => $today->subYears(38 + $i * 7), 'mobile' => '98'.$this->digits(8),
                'registration_date' => $year->starts_on, 'status' => 'active',
            ]);
            $teachers[] = Teacher::create(['code' => sprintf('TCH-%03d', $i + 1), 'resident_id' => $person->id, 'user_id' => $user->id, 'joining_date' => $today->subYears(3 + $i)]);
        }

        // Teacher 1: class teacher of Class 1-A and 1-B, teaches Quran + Arabic there. Teacher 2: Classes 2 and 3.
        foreach ($divisions as $index => $division) {
            $teacher = $index < 2 ? $teachers[0] : $teachers[1];
            TeacherClassAssignment::create(['teacher_id' => $teacher->id, 'division_id' => $division->id, 'is_class_teacher' => true]);
            foreach ($subjects as $subject) {
                TeacherSubjectAssignment::create(['teacher_id' => $teacher->id, 'division_id' => $division->id, 'subject_id' => $subject->id]);
            }
        }

        // Students = the children of the sample households.
        $children = Resident::query()->with('household')->whereIn('relation_to_head', ['son', 'daughter'])->whereNotNull('household_id')->orderBy('id')->get();
        $enrollments = [];
        foreach ($children as $i => $child) {
            $division = $divisions[$i % count($divisions)];
            $student = Student::create([
                'code' => sprintf('STU-%05d', $i + 1), 'admission_no' => sprintf('ADM-%04d', $i + 1),
                'full_name' => $child->full_name, 'full_name_local' => $child->full_name_local, 'gender' => $child->gender,
                'date_of_birth' => $child->date_of_birth, 'father_name' => $child->father_name, 'mother_name' => $child->mother_name,
                'admission_date' => $year->starts_on, 'guardian_name' => $child->father_name, 'guardian_relation' => 'father',
                'guardian_mobile' => $child->household->mobile,
            ]);
            $enrollments[] = StudentEnrollment::create([
                'student_id' => $student->id, 'academic_year_id' => $year->id, 'division_id' => $division->id,
                'roll_number' => intdiv($i, count($divisions)) + 1, 'enrolled_on' => $year->starts_on,
            ]);
        }

        // Attendance for the last 14 days (skip Fridays); today only for Class 1-A, so others show as "not marked".
        for ($d = 14; $d >= 0; $d--) {
            $date = $today->subDays($d);
            if ($date->isFriday()) {
                continue;
            }
            foreach ($divisions as $index => $division) {
                if ($d === 0 && $index > 0) {
                    continue;
                }
                $markedBy = $index < 2 ? $teacherUser->id : $secondUser->id;
                $sheet = AttendanceSheet::create(['division_id' => $division->id, 'attendance_date' => $date, 'marked_by' => $markedBy, 'submitted_at' => now()]);
                foreach ($enrollments as $e => $enrollment) {
                    if ($enrollment->division_id !== $division->id) {
                        continue;
                    }
                    // A couple of students have poor attendance so the "low attendance" list has content.
                    $roll = mt_rand(1, 100);
                    $status = $e % 11 === 0 ? ($roll <= 45 ? 'absent' : 'present') : ($roll <= 6 ? 'absent' : ($roll <= 10 ? 'late' : ($roll <= 12 ? 'leave' : 'present')));
                    Attendance::create(['attendance_sheet_id' => $sheet->id, 'student_enrollment_id' => $enrollment->id, 'attendance_date' => $date, 'status' => $status]);
                }
            }
        }

        // An examination in marks entry, with some marks entered.
        $scale = GradeScale::query()->where('is_default', true)->first();
        $exam = Examination::create([
            'academic_year_id' => $year->id, 'name' => 'Half-yearly examination', 'type' => 'half_yearly', 'grade_scale_id' => $scale->id,
            'starts_on' => $today->subDays(10), 'ends_on' => $today->subDays(3), 'status' => 'marks_entry',
        ]);
        Examination::create([
            'academic_year_id' => $year->id, 'name' => 'Monthly test – '.$today->addMonthNoOverflow()->format('F'), 'type' => 'monthly_test', 'grade_scale_id' => $scale->id,
            'starts_on' => $today->addDays(20), 'ends_on' => $today->addDays(22), 'status' => 'scheduled',
        ]);

        foreach (MadrasaClass::all() as $class) {
            foreach ($subjects as $subject) {
                $examSubject = ExaminationSubject::create(['examination_id' => $exam->id, 'class_id' => $class->id, 'subject_id' => $subject->id, 'max_marks' => 50, 'pass_marks' => 18]);
                if ($subject->code !== 'QURAN') {
                    continue; // only Quran marks entered so far
                }
                foreach ($enrollments as $enrollment) {
                    if ($enrollment->division->class_id !== $class->id || mt_rand(1, 10) > 7) {
                        continue;
                    }
                    Mark::create(['examination_subject_id' => $examSubject->id, 'student_enrollment_id' => $enrollment->id, 'marks_obtained' => mt_rand(15, 50), 'entered_by' => $teacherUser->id]);
                }
            }
        }
    }
}
