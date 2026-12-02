<?php

declare(strict_types=1);

namespace Statikbe\LaravelChainedTranslator;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Combines translation lines whose keys can be nested arrays, dotted keys or both.
 *
 * Custom lines are saved with dotted keys, e.g. 'attributes.email', while app files are usually nested, e.g.
 * 'attributes' => ['email' => ...]. Laravel finds a dotted key when asked for 'validation.attributes.email',
 * but not when asked for the whole 'validation.attributes' array, as the validator does. So a dotted key is
 * placed inside the nested arrays, and into the longest key that already exists: a custom line
 * 'custom.items.*.name.required' goes into 'custom' => ['items.*.name' => ['required' => ...]].
 *
 * A line is placed as a whole or not at all, as Laravel finds a line only when its key is nested all the way or
 * flat at the top of the group. A line that cannot be nested, e.g. 'pages.list.show' when 'pages.list' is a
 * translation line, or 'pages.list' when lines are nested under it, stays flat at the top of the group with its
 * full key, also when it comes from a nested array. So Laravel finds every line, whichever file it comes from.
 */
final class TranslationLines
{
    /**
     * Places the dotted keys of the lines inside their nested arrays. A dotted key overrides the nested
     * line it points to, as Laravel looks up dotted keys first.
     *
     * @param array<array-key, mixed> $lines
     * @return array<array-key, mixed>
     */
    public static function undot(array $lines): array
    {
        $dotted = array_filter($lines, TranslationKey::isDotted(...), ARRAY_FILTER_USE_KEY);

        return self::merge(array_diff_key($lines, $dotted), $dotted);
    }

    /**
     * Lays the overriding lines over the lines, placing each key in the existing nested arrays.
     *
     * A key stays flat at the top of the group, with its full key, when it cannot be split into segments
     * (see TranslationKey::isSplittable()), when one of its parents is a translation line, e.g. 'between.numeric' when
     * 'between' is a string, or when it is a translation line that would replace the lines nested under it.
     * Lines nested under a key that is a translation line stay flat too, each with its full key.
     *
     * @param array<array-key, mixed> $lines
     * @param array<array-key, mixed> $overrides
     * @return array<array-key, mixed>
     */
    public static function merge(array $lines, array $overrides): array
    {
        /** @var mixed $value */
        foreach ($overrides as $key => $value) {
            $flat = [];
            $lines = array_replace(self::place($lines, $key, $value, '', $flat), $flat);
        }

        return $lines;
    }

    /**
     * Merges the overriding lines into the lines nested under the prefix. Lines that cannot be placed are
     * added to $flat with their full key.
     *
     * @param array<array-key, mixed> $lines
     * @param array<array-key, mixed> $overrides
     * @param array<array-key, mixed> $flat
     * @return array<array-key, mixed>
     */
    private static function mergeUnder(array $lines, array $overrides, string $prefix, array &$flat): array
    {
        /** @var mixed $value */
        foreach ($overrides as $key => $value) {
            $lines = self::place($lines, $key, $value, $prefix, $flat);
        }

        return $lines;
    }

    /**
     * Places the line in the lines nested under the prefix, or adds it to $flat with its full key when it
     * cannot be placed. The lines are returned unchanged then.
     *
     * @param array<array-key, mixed> $lines
     * @param array<array-key, mixed> $flat
     * @return array<array-key, mixed>
     */
    private static function place(array $lines, int|string $key, mixed $value, string $prefix, array &$flat): array
    {
        if (array_key_exists($key, $lines)) {
            return self::override($lines, $key, $value, $prefix, $flat);
        }

        $leaves = self::leavesBelongingInDottedKeys($lines, $key, $value);

        if ($leaves !== null) {
            return self::mergeUnder($lines, $leaves, $prefix, $flat);
        }

        return self::placeNew($lines, $key, $value, $prefix, $flat);
    }

    /**
     * The lines of a nested array as dotted keys, when they belong in existing keys with dots, e.g.
     * 'items' => ['*' => ['name' => ...]] belongs in 'items.*.name' => [...]. Otherwise null.
     *
     * @param array<array-key, mixed> $lines
     * @return array<string, mixed>|null
     */
    private static function leavesBelongingInDottedKeys(array $lines, int|string $key, mixed $value): ?array
    {
        $hasDottedKeysUnder = collect(array_keys($lines))
            ->contains(static fn(int|string $line): bool => str_starts_with((string) $line, $key . '.'));

        if (!is_array($value) || !$hasDottedKeysUnder) {
            return null;
        }

        /** @var array<string, mixed> $leaves */
        $leaves = Arr::dot($value, $key . '.');

        return collect(array_keys($leaves))->every(TranslationKey::isSplittable(...)) ? $leaves : null;
    }

    /**
     * Places a key that is not in the lines yet: a dotted key in the longest existing key it starts with,
     * e.g. 'items.*.name' before 'items', or else nested under its first segment. Kept flat when nesting would
     * replace a translation line, here or deeper, or the lines nested under the key.
     *
     * @param array<array-key, mixed> $lines
     * @param array<array-key, mixed> $flat
     * @return array<array-key, mixed>
     */
    private static function placeNew(array $lines, int|string $key, mixed $value, string $prefix, array &$flat): array
    {
        if (!TranslationKey::isDotted($key)) {
            $lines[$key] = $value;

            return $lines;
        }

        $parent = TranslationKey::longestExistingParent($lines, (string) $key) ?? Str::before((string) $key, '.');
        $rest = Str::after((string) $key, $parent . '.');
        /** @var mixed $parentLines */
        $parentLines = $lines[$parent] ?? [];

        if (!is_array($parentLines)) {
            self::keepFlat($flat, TranslationKey::join($prefix, $key), $value);

            return $lines;
        }

        return array_replace($lines, [
            $parent => self::place($parentLines, $rest, $value, TranslationKey::join($prefix, $parent), $flat),
        ]);
    }

    /**
     * Overrides an existing line: an array line is merged with an overriding array, a translation line is
     * replaced by a translation line. A translation line does not replace an array line, nor the other way
     * around: the overriding lines stay flat, or Laravel would no longer find the lines they replace.
     *
     * @param array<array-key, mixed> $lines
     * @param array<array-key, mixed> $flat
     * @return array<array-key, mixed>
     */
    private static function override(array $lines, int|string $key, mixed $value, string $prefix, array &$flat): array
    {
        /** @var mixed $line */
        $line = $lines[$key];

        if (is_array($line) && is_array($value)) {
            return array_replace($lines, [$key => self::mergeUnder(
                $line,
                $value,
                TranslationKey::join($prefix, $key),
                $flat,
            )]);
        }

        if (!is_array($line) && !is_array($value)) {
            return array_replace($lines, [$key => $value]);
        }

        self::keepFlat($flat, TranslationKey::join($prefix, $key), $value);

        return $lines;
    }

    /**
     * Adds a line that cannot be nested to the flat lines: a translation line with its full key, an array
     * with the full key of each of its lines, as Laravel finds a flat key only when it is a whole line.
     *
     * @param array<array-key, mixed> $flat
     */
    private static function keepFlat(array &$flat, string $key, mixed $value): void
    {
        $flat = array_replace($flat, is_array($value) ? Arr::dot($value, $key . '.') : [$key => $value]);
    }
}
