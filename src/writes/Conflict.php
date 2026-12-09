<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\writes;

use DateTimeInterface;
use Mcp\Exception\ToolCallException;

/**
 * Refuses a write when the entry changed after the agent read it, so a write
 * built on stale content does not overwrite someone else's edit.
 */
final class Conflict {
    public static function assertUnchanged(mixed $expected, ?DateTimeInterface $actual): void {
        if ($expected === null || $actual === null) {
            return;
        }

        $timestamp = is_string($expected) ? strtotime($expected) : false;
        if ($timestamp === false) {
            throw new ToolCallException('expectedDateUpdated is not a date. Pass the dateUpdated value elements_get returned.');
        }

        // Compared to the second: that is the precision Craft stores and reports.
        if ($timestamp !== $actual->getTimestamp()) {
            throw new ToolCallException(
                'The entry changed after you read it (dateUpdated is now ' . $actual->format(DATE_ATOM) . ').'
                . ' Read it again with elements_get, reapply your change, and pass the new dateUpdated.',
            );
        }
    }
}
