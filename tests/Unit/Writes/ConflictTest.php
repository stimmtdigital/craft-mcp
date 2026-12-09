<?php

declare(strict_types=1);

use Mcp\Exception\ToolCallException;
use stimmt\craft\Mcp\writes\Conflict;

describe('Conflict::assertUnchanged()', function () {
    $actual = new DateTimeImmutable('2026-12-09 15:40:12', new DateTimeZone('UTC'));

    it('lets a write through when the entry is as the agent read it, in any date notation', function (string $expected) use ($actual) {
        Conflict::assertUnchanged($expected, $actual);
        expect(true)->toBeTrue();
    })->with([['2026-12-09T15:40:12+00:00'], ['2026-12-09T16:40:12+01:00']]);

    it('does nothing when the agent did not ask for the check', function () use ($actual) {
        Conflict::assertUnchanged(null, $actual);
        expect(true)->toBeTrue();
    });

    it('refuses a write built on a version that has since changed, naming the current one', function () use ($actual) {
        expect(fn () => Conflict::assertUnchanged('2026-12-09T15:40:11+00:00', $actual))
            ->toThrow(ToolCallException::class, '2026-12-09T15:40:12+00:00');
    });

    it('refuses a value that is not a date rather than skipping the check', function () use ($actual) {
        expect(fn () => Conflict::assertUnchanged('yesterday-ish', $actual))->toThrow(ToolCallException::class, 'not a date');
    });
});
