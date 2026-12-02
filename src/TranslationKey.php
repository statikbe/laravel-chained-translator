<?php

declare(strict_types=1);

namespace Statikbe\LaravelChainedTranslator;

use Illuminate\Support\Str;

/**
 * Translation keys with dots, e.g. 'attributes.email', and how they split into nested keys.
 */
final class TranslationKey
{
    /**
     * The full key of a key nested under the prefix, e.g. 'pages.list' for 'list' under 'pages'.
     */
    public static function join(string $prefix, int|string $key): string
    {
        return $prefix === '' ? (string) $key : $prefix . '.' . $key;
    }

    /**
     * The longest key in the lines that the dotted key starts with, e.g. 'items.*.name' for
     * 'items.*.name.required', or null when there is none.
     *
     * @param array<array-key, mixed> $lines
     */
    public static function longestExistingParent(array $lines, string $key): ?string
    {
        $parent = $key;

        while (str_contains($parent, '.')) {
            $parent = Str::beforeLast($parent, '.');

            if (array_key_exists($parent, $lines)) {
                return $parent;
            }
        }

        return null;
    }

    /**
     * Whether the key can be split into nested keys and has a dot to split on.
     */
    public static function isDotted(int|string $key): bool
    {
        return str_contains((string) $key, '.') && self::isSplittable($key);
    }

    /**
     * Whether the key can be split on its dots. Not when a dot is followed by a space, as the key is likely
     * a sentence, e.g. "Saved. Thanks.", or when a segment is empty, e.g. "etc.".
     */
    public static function isSplittable(int|string $key): bool
    {
        return !str_contains((string) $key, '. ') && !in_array('', explode('.', (string) $key), true);
    }
}
