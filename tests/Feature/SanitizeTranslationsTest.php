<?php

declare(strict_types=1);

use Statikbe\LaravelChainedTranslator\ChainedTranslationManager;
use Statikbe\LaravelChainedTranslator\TranslationGroupFinder;

beforeEach(function () {
    $this->useTemporaryLangDirectories();
    $this->app->instance(ChainedTranslationManager::class, $this->translationManager());
});

describe('ChainedTranslationManager::sanitizeCustomTranslations', function () {
    it('sanitizes a PHP group and returns the changes', function () {
        $this->writeLangFile($this->customLangPath . '/nl/test.php', [
            'hello' => 'KIK<script>alert(1)</script>',
            'plain' => 'Tom & Jerry',
        ]);

        $changes = $this->translationManager()->sanitizeCustomTranslations('nl', 'test');

        expect($changes)->toBe(['hello' => ['KIK<script>alert(1)</script>', 'KIK']]);
        expect($this->readLangFile($this->customLangPath . '/nl/test.php'))->toBe([
            'hello' => 'KIK',
            'plain' => 'Tom & Jerry',
        ]);
    });

    it('keeps the structure of nested lines', function () {
        $this->writeLangFile($this->customLangPath . '/nl/test.php', [
            'attributes' => ['email' => '<img src=x onerror="x()">e-mail', 'name' => 'name'],
        ]);

        $changes = $this->translationManager()->sanitizeCustomTranslations('nl', 'test');

        expect(array_keys($changes))->toBe(['attributes.email']);
        expect($this->readLangFile($this->customLangPath . '/nl/test.php'))->toBe([
            'attributes' => ['email' => 'e-mail', 'name' => 'name'],
        ]);
    });

    it('sanitizes JSON translations', function () {
        $this->writeLangFile($this->customLangPath . '/en.json', '{"Bye": "<a href=\"javascript:x()\">Bye</a>"}');

        $this->translationManager()->sanitizeCustomTranslations('en', 'json-file');

        expect($this->readLangFile($this->customLangPath . '/en.json'))
            ->toBe(['Bye' => '<a rel="noopener noreferrer">Bye</a>']);
    });

    it('does not write the file on a dry run or when nothing changes', function (string $contents, bool $dryRun) {
        $file = $this->customLangPath . '/nl/test.php';
        $this->writeLangFile($file, $contents);

        $this->translationManager()->sanitizeCustomTranslations('nl', 'test', $dryRun);

        expect(file_get_contents($file))->toBe($contents);
    })->with([
        'dry run' => ["<?php return ['hello' => '<script>x()</script>'];", true],
        'nothing to sanitize' => ["<?php return ['hello' => '<b>Hallo</b> :name'];", false],
    ]);
});

describe('TranslationGroupFinder::findLocalesIn', function () {
    it('finds the locale directories and JSON files', function () {
        $this->writeLangFile($this->customLangPath . '/nl/test.php', ['a' => 'b']);
        $this->writeLangFile($this->customLangPath . '/fr.json', '{}');
        $this->writeLangFile($this->customLangPath . '/vendor/package/en/x.php', ['a' => 'b']);
        mkdir($this->customLangPath . '/not a locale');

        expect(app(TranslationGroupFinder::class)->findLocalesIn($this->customLangPath))->toBe(['fr', 'nl']);
    });

    it('returns no locales for a directory that does not exist', function () {
        expect(app(TranslationGroupFinder::class)->findLocalesIn($this->customLangPath . '/missing'))->toBe([]);
    });
});

describe('chainedtranslator:sanitize', function () {
    it('sanitizes all custom translations', function () {
        $this->writeLangFile($this->customLangPath . '/nl/test.php', ['hello' => 'KIK<script>alert(1)</script>']);
        $this->writeLangFile($this->customLangPath . '/en.json', '{"Bye": "<img src=x onerror=\"x()\">Bye"}');

        $this->artisan('chainedtranslator:sanitize')
            ->expectsOutputToContain('[nl] test.hello')
            ->expectsOutputToContain('[en] json-file.Bye')
            ->expectsOutputToContain('2 translation(s) sanitized.')
            ->assertSuccessful();

        expect($this->readLangFile($this->customLangPath . '/nl/test.php'))->toBe(['hello' => 'KIK']);
        expect($this->readLangFile($this->customLangPath . '/en.json'))->toBe(['Bye' => 'Bye']);
    });

    it('does not save anything with --dry-run', function () {
        $file = $this->customLangPath . '/nl/test.php';
        $contents = "<?php return ['hello' => 'KIK<script>alert(1)</script>'];";
        $this->writeLangFile($file, $contents);

        $this->artisan('chainedtranslator:sanitize', ['--dry-run' => true])
            ->expectsOutputToContain('[nl] test.hello')
            ->expectsOutputToContain('1 translation(s) would be sanitized.')
            ->assertSuccessful();

        expect(file_get_contents($file))->toBe($contents);
    });

    it('reports when there is nothing to sanitize', function () {
        $this->writeLangFile($this->customLangPath . '/nl/test.php', ['hello' => '<strong>Hallo</strong> :name']);

        $this->artisan('chainedtranslator:sanitize')
            ->expectsOutputToContain('No translations contain unsafe HTML.')
            ->assertSuccessful();
    });

    it('fails, but sanitizes the other groups, when a file cannot be read', function () {
        $this->writeLangFile($this->customLangPath . '/nl/broken.php', "<?php return 'not an array';");
        $this->writeLangFile($this->customLangPath . '/nl/test.php', ['hello' => '<script>x()</script>Hallo']);

        $this->artisan('chainedtranslator:sanitize')
            ->expectsOutputToContain('[nl] broken')
            ->assertFailed();

        expect($this->readLangFile($this->customLangPath . '/nl/test.php'))->toBe(['hello' => 'Hallo']);
    });
});
