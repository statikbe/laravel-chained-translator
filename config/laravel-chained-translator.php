<?php

return [
    /*
    |--------------------------------------------------------------------------
    | The name of the lang directory containing the custom translations
    |--------------------------------------------------------------------------
    | The directory name of the translations of that will override the default
    | translations.
    */
    'custom_lang_directory_name' => 'lang-custom',

    /*
    |--------------------------------------------------------------------------
    | Adds a .gitignore file to the custom language directory
    |--------------------------------------------------------------------------
    | If true, a .gitignore file is added to the custom language directory, if
    | the directory does not exist yet.
    */
    'add_gitignore_to_custom_lang_directory' => true,

    /*
    |--------------------------------------------------------------------------
    | Group translation keys in to arrays
    |--------------------------------------------------------------------------
    | You can choose if the translations keys are in dotted notation or grouped
    | using arrays.
    |
    | True: saved as nested arrays, f.e.
    |   'key' => [
    |       'detail' => 'translation',
    |   ]
    |
    | False: saved as dotted keys, f.e.
    |   'key.detail' => 'translation',
    |
    */
    'group_keys_in_array' => false,

    /*
    |--------------------------------------------------------------------------
    | Json group name
    |--------------------------------------------------------------------------
    | You can customize what group is used for all json translations.
    */
    'json_group' => 'json-file',

    /*
    |--------------------------------------------------------------------------
    | Sanitize HTML
    |--------------------------------------------------------------------------
    | Translations are often printed unescaped (e.g. {!! __('...') !!}), so
    | translation managers can remove unsafe HTML (scripts, event handlers,
    | styles, iframes, javascript: and data: URLs, ...) with
    | TranslationHtmlSanitizer before they save a translation. Only these
    | elements and attributes are kept. Translations without HTML tags are
    | not changed. ChainedTranslationManager::save() does not sanitize.
    | Clean translations that were saved before with:
    | php artisan chainedtranslator:sanitize --dry-run
    */
    'sanitize_html' => [
        // Allowed elements with their allowed attributes. rel="noopener noreferrer" is always added to links.
        'allowed_elements' => [
            'a' => ['href', 'title', 'target', 'rel'],
            'strong' => [],
            'em' => [],
            'b' => [],
            'i' => [],
            'u' => [],
            'p' => [],
            'br' => [],
            'span' => [],
            'sup' => [],
            'sub' => [],
            'small' => [],
            's' => [],
            'del' => [],
            'mark' => [],
            'abbr' => ['title'],
            'code' => [],
            'blockquote' => [],
            'h1' => [],
            'h2' => [],
            'h3' => [],
            'h4' => [],
            'h5' => [],
            'h6' => [],
            'ul' => [],
            'ol' => [],
            'li' => [],
        ],

        // Allowed URL schemes for links.
        'allowed_link_schemes' => ['https', 'http', 'mailto'],

        // Allow relative links, e.g. href="/privacy".
        'allow_relative_links' => true,
    ],
];
