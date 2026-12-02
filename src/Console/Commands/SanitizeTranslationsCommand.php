<?php

declare(strict_types=1);

namespace Statikbe\LaravelChainedTranslator\Console\Commands;

use Illuminate\Console\Command;
use Statikbe\LaravelChainedTranslator\ChainedTranslationManager;
use Statikbe\LaravelChainedTranslator\Exceptions\InvalidTranslationPathException;
use Statikbe\LaravelChainedTranslator\Exceptions\SaveTranslationFileException;
use Statikbe\LaravelChainedTranslator\TranslationGroupFinder;
use Symfony\Component\Console\Formatter\OutputFormatter;

class SanitizeTranslationsCommand extends Command
{
    /**
     * The name and signature of the console command
     */
    protected $signature = 'chainedtranslator:sanitize
                            {--dry-run : Only list the translations that would change, without saving them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Removes unsafe HTML (scripts, event handlers, dangerous links, ...) from the custom translations.';

    /**
     * Execute the console command.
     *
     * @return int The exit code: Command::SUCCESS or Command::FAILURE.
     */
    public function handle(
        ChainedTranslationManager $chainedTranslationManager,
        TranslationGroupFinder $groupFinder,
    ): int {
        $dryRun = (bool) $this->option('dry-run');
        $customLangPath = (string) $this->laravel->make('chained-translator.path.lang.custom');
        $groups = $groupFinder->findIn([$customLangPath]);
        $changed = 0;
        $failed = false;

        foreach ($groupFinder->findLocalesIn($customLangPath) as $locale) {
            foreach ($groups as $group) {
                try {
                    $changes = $chainedTranslationManager->sanitizeCustomTranslations($locale, $group, $dryRun);
                } catch (InvalidTranslationPathException|SaveTranslationFileException $ex) {
                    $failed = true;
                    $this->error("[{$locale}] {$group}: {$ex->getMessage()}");

                    continue;
                }

                foreach ($changes as $key => [$old, $new]) {
                    $changed++;
                    // Escaped, so HTML in a translation is not read as console formatting.
                    $this->line("<comment>[{$locale}] {$group}.{$key}</comment>");
                    $this->line('  <fg=red>- ' . OutputFormatter::escape($old) . '</>');
                    $this->line('  <fg=green>+ ' . OutputFormatter::escape($new) . '</>');
                }
            }
        }

        $this->info(match (true) {
            $changed === 0 => 'No translations contain unsafe HTML.',
            $dryRun => "{$changed} translation(s) would be sanitized. Run the command without --dry-run to save them.",
            default => "{$changed} translation(s) sanitized.",
        });

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
