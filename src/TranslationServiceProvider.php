<?php

declare(strict_types=1);

namespace Statikbe\LaravelChainedTranslator;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Statikbe\LaravelChainedTranslator\Facades\ChainedTranslator;
use Statikbe\LaravelChainedTranslator\Sanitizing\TranslationHtmlSanitizer;

class TranslationServiceProvider extends BaseTranslationServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->singleton(ChainedTranslatorConfig::class);

        // first add the lang custom dir because other dependencies need this
        $this->app->instance('chained-translator.path.lang.custom', $this->getCustomLangPath());

        // create custom language directory and add .gitignore file to avoid commits of customer translations:
        if (!file_exists($this->getCustomLangPath())) {
            $this->buildCustomLangDir();
        }

        // add the parent dependencies
        parent::register();

        // add the chained translation manager who needs parent dependencies
        $this->app->singleton(ChainedTranslationManager::class, function ($app) {
            assert(
                $app instanceof \Illuminate\Contracts\Foundation\Application,
                'App must be an instance of \Illuminate\Contracts\Foundation\Application.',
            );
            $files = $app->make(Filesystem::class);
            $loader = $app->make(ChainLoader::class);
            $config = $app->make(ChainedTranslatorConfig::class);
            $path = $this->getCustomLangPath();

            return new ChainedTranslationManager(
                $files,
                $loader,
                $path,
                $config,
                $app->make(TranslationHtmlSanitizer::class),
            );
        });

        $this->app->bind(TranslationHtmlSanitizer::class, self::makeSanitizer(...));

        // register the facade alias
        $this->app->alias(ChainedTranslationManager::class, ChainedTranslator::class);
    }

    private static function makeSanitizer(Application $app): TranslationHtmlSanitizer
    {
        return TranslationHtmlSanitizer::fromConfig($app->make(ChainedTranslatorConfig::class));
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            ...parent::provides(),
            'chained-translator.path.lang.custom',
            ChainedTranslationManager::class,
            ChainedTranslatorConfig::class,
            TranslationHtmlSanitizer::class,
        ];
    }

    private function getCustomLangPath(): string
    {
        $config = $this->app->make(ChainedTranslatorConfig::class);
        $customLangDirName = $config->getCustomLangDirectoryName();

        if (!file_exists($this->app->basePath($customLangDirName))) {
            if (
                file_exists($this->app->resourcePath($customLangDirName))
                || file_exists($this->app->resourcePath('lang'))
            ) {
                return $this->app->resourcePath($customLangDirName);
            }
        }

        return $this->app->basePath($customLangDirName);
    }

    private function buildCustomLangDir(): void
    {
        $config = $this->app->make(ChainedTranslatorConfig::class);
        $fileSystem = $this->app->make(Filesystem::class);
        $customLangPath = $this->getCustomLangPath();
        $fileSystem->makeDirectory($customLangPath, 0o755, true);
        if ($config->shouldAddGitignoreToCustomLangDirectory()) {
            $fileSystem->put($customLangPath . '/.gitignore', "*\n!.gitignore\n");
        }
    }
}
