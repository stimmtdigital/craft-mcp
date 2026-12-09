<?php

declare(strict_types=1);

use craft\elements\Asset;
use craft\elements\Entry;
use Mcp\Exception\ToolCallException;
use stimmt\craft\Mcp\elements\refs\Resolution;
use stimmt\craft\Mcp\writes\RelationKeys;

describe('RelationKeys::translate()', function () {
    $resolve = static fn (string $type, array $key): Resolution => match (true) {
        $type === Entry::class && ($key['slug'] ?? null) === 'launch' => Resolution::one(12),
        $type === Asset::class && ($key['filename'] ?? null) === 'hero.jpg' => Resolution::one(40),
        ($key['slug'] ?? null) === 'twice' => Resolution::ambiguous(),
        default => Resolution::none(),
    };
    $types = ['related' => Entry::class, 'image' => Asset::class];

    it('turns natural keys into ids and leaves ids and other fields alone', function () use ($resolve, $types) {
        $fields = RelationKeys::translate([
            'related' => [['section' => 'news', 'slug' => 'launch'], 7],
            'image' => [['volume' => 'uploads', 'filename' => 'hero.jpg']],
            'body' => ['not' => 'a relation'],
        ], $types, $resolve);

        expect($fields)->toBe([
            'related' => [12, 7],
            'image' => [40],
            'body' => ['not' => 'a relation'],
        ]);
    });

    // Dropping a key that matches nothing would quietly remove a relation the
    // agent asked for; guessing between two would relate the wrong one.
    it('refuses a key that matches nothing or more than one element, naming the field', function (array $key, string $why) use ($resolve, $types) {
        expect(fn () => RelationKeys::translate(['related' => [$key]], $types, $resolve))
            ->toThrow(ToolCallException::class, $why);
    })->with([
        [['section' => 'news', 'slug' => 'missing'], 'related: No entry matches'],
        [['section' => 'news', 'slug' => 'twice'], 'related: This key matches more than one entry'],
    ]);
});
