<?php

namespace Database\Seeders;

use App\Modules\Accounting\Enums\FundType;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Madrasa\Academics\Models\GradeScale;
use App\Modules\Madrasa\Academics\Models\Subject;
use Illuminate\Database\Seeder;

/**
 * Production-safe, idempotent reference data from the brief:
 * funds, income/expense categories, default subjects and a default grade scale.
 * Names are drafts in Kannada and Malayalam pending native-speaker review.
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $general = Fund::query()->updateOrCreate(['code' => 'GENERAL'], [
            'name' => ['en' => 'General Fund', 'kn' => 'ಸಾಮಾನ್ಯ ನಿಧಿ', 'ml' => 'പൊതു ഫണ്ട്'],
            'type' => FundType::General,
        ]);

        $zakat = Fund::query()->updateOrCreate(['code' => 'ZAKAT'], [
            'name' => ['en' => 'Zakat Fund', 'kn' => 'ಝಕಾತ್ ನಿಧಿ', 'ml' => 'സകാത്ത് ഫണ്ട്'],
            'type' => FundType::Zakat,
        ]);

        $income = [
            ['monthly_contribution', ['en' => 'Monthly contributions', 'kn' => 'ಮಾಸಿಕ ವಂತಿಗೆ', 'ml' => 'മാസ വരിസംഖ്യ'], $general, true],
            ['general_donation', ['en' => 'General donations', 'kn' => 'ಸಾಮಾನ್ಯ ದೇಣಿಗೆ', 'ml' => 'പൊതു സംഭാവന'], $general, false],
            ['zakat_collection', ['en' => 'Zakat collections', 'kn' => 'ಝಕಾತ್ ಸಂಗ್ರಹ', 'ml' => 'സകാത്ത് ശേഖരണം'], $zakat, false],
            ['other_contribution', ['en' => 'Other contributions', 'kn' => 'ಇತರ ವಂತಿಗೆ', 'ml' => 'മറ്റ് സംഭാവനകൾ'], $general, false],
            ['other_income', ['en' => 'Other income', 'kn' => 'ಇತರ ಆದಾಯ', 'ml' => 'മറ്റ് വരവ്'], $general, false],
        ];

        foreach ($income as $i => [$code, $name, $fund, $isContribution]) {
            IncomeCategory::query()->updateOrCreate(['code' => $code], [
                'name' => $name,
                'default_fund_id' => $fund->id,
                'is_contribution' => $isContribution,
                'is_system' => true,
                'sort_order' => $i,
            ]);
        }

        $expenses = [
            ['maintenance', ['en' => 'Mosque maintenance', 'kn' => 'ಮಸೀದಿ ನಿರ್ವಹಣೆ', 'ml' => 'പള്ളി പരിപാലനം']],
            ['salaries', ['en' => 'Salaries', 'kn' => 'ವೇತನಗಳು', 'ml' => 'ശമ്പളം']],
            ['electricity', ['en' => 'Electricity', 'kn' => 'ವಿದ್ಯುತ್', 'ml' => 'വൈദ്യുതി']],
            ['water', ['en' => 'Water', 'kn' => 'ನೀರು', 'ml' => 'വെള്ളം']],
            ['community_welfare', ['en' => 'Community welfare', 'kn' => 'ಸಮುದಾಯ ಕಲ್ಯಾಣ', 'ml' => 'സാമൂഹിക ക്ഷേമം']],
            ['religious_events', ['en' => 'Religious events', 'kn' => 'ಧಾರ್ಮಿಕ ಕಾರ್ಯಕ್ರಮಗಳು', 'ml' => 'മതപരമായ പരിപാടികൾ']],
            ['administration', ['en' => 'Administration', 'kn' => 'ಆಡಳಿತ', 'ml' => 'ഭരണം']],
            ['repairs', ['en' => 'Repairs', 'kn' => 'ದುರಸ್ತಿ', 'ml' => 'അറ്റകുറ്റപ്പണി']],
            ['other_expenses', ['en' => 'Other expenses', 'kn' => 'ಇತರ ಖರ್ಚು', 'ml' => 'മറ്റ് ചെലവുകൾ']],
        ];

        foreach ($expenses as $i => [$code, $name]) {
            ExpenseCategory::query()->updateOrCreate(['code' => $code], [
                'name' => $name,
                'is_system' => true,
                'sort_order' => $i,
            ]);
        }

        // Zakat may only pay community welfare by default (editable in Accounts setup).
        $zakat->payableCategories()->syncWithoutDetaching(
            ExpenseCategory::query()->where('code', 'community_welfare')->pluck('id')
        );

        $subjects = [
            ['QURAN', ['en' => 'Quran', 'kn' => 'ಕುರ್‌ಆನ್', 'ml' => 'ഖുർആൻ']],
            ['HIFZ', ['en' => 'Hifz', 'kn' => 'ಹಿಫ್ಝ್', 'ml' => 'ഹിഫ്ള്']],
            ['ARABIC', ['en' => 'Arabic', 'kn' => 'ಅರಬಿಕ್', 'ml' => 'അറബി']],
            ['ISLAMIC', ['en' => 'Islamic Studies', 'kn' => 'ಇಸ್ಲಾಮಿಕ್ ಅಧ್ಯಯನ', 'ml' => 'ഇസ്ലാമിക പഠനം']],
            ['FIQH', ['en' => 'Fiqh', 'kn' => 'ಫಿಖ್ಹ್', 'ml' => 'ഫിഖ്ഹ്']],
            ['HADITH', ['en' => 'Hadith', 'kn' => 'ಹದೀಸ್', 'ml' => 'ഹദീസ്']],
            ['AKHLAQ', ['en' => 'Akhlaq', 'kn' => 'ಅಖ್ಲಾಕ್', 'ml' => 'അഖ്‌ലാഖ്']],
        ];

        foreach ($subjects as $i => [$code, $name]) {
            Subject::query()->updateOrCreate(['code' => $code], [
                'name' => $name,
                'is_default' => true,
                'sort_order' => $i,
            ]);
        }

        if (GradeScale::query()->doesntExist()) {
            $scale = GradeScale::create(['name' => 'Default', 'is_default' => true]);
            $bands = [
                ['A+', 90, 100, true], ['A', 80, 89.99, true], ['B+', 70, 79.99, true], ['B', 60, 69.99, true],
                ['C', 50, 59.99, true], ['D', 40, 49.99, true], ['E', 0, 39.99, false],
            ];
            foreach ($bands as $i => [$grade, $min, $max, $passing]) {
                $scale->bands()->create([
                    'grade' => $grade,
                    'min_percentage' => $min,
                    'max_percentage' => $max,
                    'is_passing' => $passing,
                    'sort_order' => $i,
                ]);
            }
        }
    }
}
