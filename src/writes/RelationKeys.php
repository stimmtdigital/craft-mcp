<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\writes;

use Closure;
use Mcp\Exception\ToolCallException;
use stimmt\craft\Mcp\elements\refs\Resolution;

/**
 * Turns natural keys in relation field values into the ids Craft's write
 * tools take, so an agent can relate {"section": "news", "slug": "launch"}
 * without looking the id up first.
 *
 * Plain values in, plain values out: the element types and the lookup are
 * passed in, so this is testable without Craft. Ids pass through untouched,
 * and a key that matches nothing (or more than one element) is refused with
 * the field named, never dropped or guessed.
 */
final class RelationKeys {
    /**
     * @param array<string, mixed> $fields field handle => value, as sent to elements_create/update
     * @param array<string, class-string> $relationTypes relation field handle => the element type it relates
     * @param Closure(class-string, array<string, mixed>): Resolution $resolve
     * @return array<string, mixed>
     */
    public static function translate(array $fields, array $relationTypes, Closure $resolve): array {
        foreach ($fields as $handle => $value) {
            $type = $relationTypes[$handle] ?? null;
            if ($type === null || !is_array($value)) {
                continue;
            }

            $fields[$handle] = array_map(
                static fn (mixed $item): mixed => is_array($item) ? self::id((string) $handle, $type, $item, $resolve) : $item,
                array_values($value),
            );
        }

        return $fields;
    }

    /**
     * @param class-string $type
     * @param array<string, mixed> $key
     * @param Closure(class-string, array<string, mixed>): Resolution $resolve
     */
    private static function id(string $handle, string $type, array $key, Closure $resolve): int {
        $resolution = $resolve($type, $key);
        if ($resolution->id !== null) {
            return $resolution->id;
        }

        $subject = strtolower(substr((string) strrchr('\\' . $type, '\\'), 1));

        throw new ToolCallException("{$handle}: " . $resolution->explain($subject) . ' (' . json_encode($key) . ').');
    }
}
