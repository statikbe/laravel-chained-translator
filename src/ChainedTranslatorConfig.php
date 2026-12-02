<?php

declare(strict_types=1);

namespace Statikbe\LaravelChainedTranslator;

use Illuminate\Support\Facades\Config;
use Statikbe\LaravelChainedTranslator\Sanitizing\TranslationHtmlSanitizer;

class ChainedTranslatorConfig
{
    /**
     * The directory name of the translations that will override the default translations.
     */
    public function getCustomLangDirectoryName(): string
    {
        return Config::string(BaseTranslationServiceProvider::NAME . '.custom_lang_directory_name', 'lang-custom');
    }

    /**
     * Whether a .gitignore file should be added to the custom language directory.
     */
    public function shouldAddGitignoreToCustomLangDirectory(): bool
    {
        return Config::boolean(BaseTranslationServiceProvider::NAME . '.add_gitignore_to_custom_lang_directory', true);
    }

    /**
     * Whether translation keys should be saved as nested arrays (true) or dotted keys (false).
     */
    public function shouldGroupKeysInArray(): bool
    {
        return Config::boolean(BaseTranslationServiceProvider::NAME . '.group_keys_in_array', false);
    }

    /**
     * The group name used for all JSON translations.
     */
    public function getJsonGroupName(): string
    {
        return Config::string(BaseTranslationServiceProvider::NAME . '.json_group', 'json-file');
    }

    /**
     * The elements, with their allowed attributes, that are kept when translations are sanitized.
     *
     * @return array<string, array<int, string>>
     */
    public function getSanitizeAllowedElements(): array
    {
        /** @var array<string, array<int, string>> */
        return Config::array(
            BaseTranslationServiceProvider::NAME . '.sanitize_html.allowed_elements',
            TranslationHtmlSanitizer::DEFAULT_ALLOWED_ELEMENTS,
        );
    }

    /**
     * The URL schemes that are allowed in links when translations are sanitized.
     *
     * @return array<int, string>
     */
    public function getSanitizeAllowedLinkSchemes(): array
    {
        /** @var array<int, string> */
        return Config::array(
            BaseTranslationServiceProvider::NAME . '.sanitize_html.allowed_link_schemes',
            TranslationHtmlSanitizer::DEFAULT_ALLOWED_LINK_SCHEMES,
        );
    }

    /**
     * Whether relative links (e.g. href="/privacy") are kept when translations are sanitized.
     */
    public function shouldSanitizeAllowRelativeLinks(): bool
    {
        return Config::boolean(BaseTranslationServiceProvider::NAME . '.sanitize_html.allow_relative_links', true);
    }
}
