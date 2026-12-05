<?php

namespace App\Console\Commands;

use App\Core\Localization\TranslationChecker;
use Illuminate\Console\Command;

/**
 * Lists translation keys present in lang/en but missing in Kannada or Malayalam.
 */
class CheckTranslations extends Command
{
    protected $signature = 'lang:check';

    protected $description = 'Check that every English translation key exists in kn and ml';

    public function handle(TranslationChecker $checker): int
    {
        $missing = $checker->missing();

        if ($missing === []) {
            $this->components->info('All translation keys are present in every language.');

            return self::SUCCESS;
        }

        foreach ($missing as $locale => $keys) {
            $this->components->error(count($keys)." keys missing in [{$locale}]");
            foreach ($keys as $key) {
                $this->line("  - {$key}");
            }
        }

        return self::FAILURE;
    }
}
