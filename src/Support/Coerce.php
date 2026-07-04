<?php

declare(strict_types=1);

namespace Maxclicks\Support;

use BackedEnum;

/**
 * Small coercion helpers for accepting either enums or their string wire values
 * in resource method arguments.
 *
 * @internal
 */
final class Coerce
{
    /** Converts a backed enum or string into its wire string, passing null through. */
    public static function stringOrNull(BackedEnum|string|null $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof BackedEnum ? (string) $value->value : $value;
    }

    /**
     * Converts a single value or a list of enums/strings into a list of wire
     * strings, passing null through.
     *
     * @param BackedEnum|string|array<int, BackedEnum|string>|null $value
     * @return list<string>|null
     */
    public static function stringListOrNull(BackedEnum|string|array|null $value): ?array
    {
        if ($value === null) {
            return null;
        }

        $items = is_array($value) ? $value : [$value];
        $result = [];
        foreach ($items as $item) {
            $result[] = $item instanceof BackedEnum ? (string) $item->value : $item;
        }

        return $result;
    }
}
