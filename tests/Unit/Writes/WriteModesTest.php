<?php

declare(strict_types=1);

use Mcp\Exception\ToolCallException;
use stimmt\craft\Mcp\elements\WriteMode;
use stimmt\craft\Mcp\writes\WriteModes;

describe('WriteModes::resolve()', function () {
    it('follows the setting when the call does not choose', function (string $setting, WriteMode $mode) {
        expect(WriteModes::resolve(null, $setting))->toBe($mode);
    })->with([['live', WriteMode::Live], ['draft', WriteMode::Draft], ['DRAFT', WriteMode::Draft]]);

    // Craft's own behaviour is the safe reading of a setting nobody can parse:
    // failing every write on the install would be worse than writing live.
    it('falls back to live for a setting it does not know', function () {
        expect(WriteModes::resolve(null, 'publish'))->toBe(WriteMode::Live);
    });

    it('lets one call choose the other mode', function () {
        expect(WriteModes::resolve('live', 'draft'))->toBe(WriteMode::Live)
            ->and(WriteModes::resolve('draft', 'live'))->toBe(WriteMode::Draft);
    });

    it('refuses a mode the call made up', function (mixed $requested) {
        expect(fn () => WriteModes::resolve($requested, 'live'))->toThrow(ToolCallException::class, 'writeMode must be');
    })->with([['publish'], [true], [1]]);
});
