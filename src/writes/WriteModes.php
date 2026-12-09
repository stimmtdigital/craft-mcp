<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\writes;

use Mcp\Exception\ToolCallException;
use stimmt\craft\Mcp\elements\WriteMode;

/**
 * Which mode one entry write uses: the agent's choice for that call when it
 * made one, otherwise the install's entryWriteMode setting.
 */
final class WriteModes {
    public static function resolve(mixed $requested, string $setting): WriteMode {
        if ($requested === null) {
            // An unrecognised setting falls back to Craft's own behaviour
            // rather than failing every write on the install.
            return WriteMode::tryFrom(strtolower($setting)) ?? WriteMode::Live;
        }

        $mode = is_string($requested) ? WriteMode::tryFrom(strtolower($requested)) : null;

        return $mode ?? throw new ToolCallException('writeMode must be "draft" or "live".');
    }
}
