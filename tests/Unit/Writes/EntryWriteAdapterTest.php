<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/yiisoft/yii2/Yii.php';

use craft\mcp\elements\adapters\EntryAdapter;
use stimmt\craft\Mcp\models\Settings;
use stimmt\craft\Mcp\writes\EntryWriteAdapter;

// Built without its constructor: the schemas only read static definitions.
$adapter = static fn (): EntryWriteAdapter => (new ReflectionClass(EntryWriteAdapter::class))->newInstanceWithoutConstructor();
$schema = static function (string $method) use ($adapter): array {
    $reflection = new ReflectionMethod(EntryWriteAdapter::class, $method);

    return $reflection->invoke($adapter());
};

describe('EntryWriteAdapter', function () use ($schema) {
    // Same handle as Craft's, so the registry replaces Craft's adapter
    // instead of offering two ways to write an entry.
    it('replaces Craft\'s own entries adapter', function () {
        expect(is_subclass_of(EntryWriteAdapter::class, EntryAdapter::class))->toBeTrue()
            ->and(EntryWriteAdapter::handle())->toBe(EntryAdapter::handle());
    });

    it('lets an update choose its write mode and name the version it was built on', function () use ($schema) {
        $properties = $schema('updateAttributesSchema')['properties'];

        expect($properties['writeMode']['enum'])->toBe(['draft', 'live'])
            ->and($properties)->toHaveKey('expectedDateUpdated')
            // Craft's own attributes are still there.
            ->and($properties)->toHaveKeys(['title', 'slug', 'enabled']);
    });

    it('lets a create choose its write mode, keeping Craft\'s required section', function () use ($schema) {
        $create = $schema('createAttributesSchema');

        expect($create['properties'])->toHaveKey('writeMode')
            ->and($create['required'])->toBe(['sectionId']);
    });
});

describe('the entryWriteMode setting', function () {
    // Live by default, so updating the plugin changes nothing for anyone who
    // has not chosen drafts.
    it('defaults to Craft\'s own behaviour and accepts only live or draft', function () {
        $settings = new Settings();
        expect($settings->entryWriteMode)->toBe('live');

        $settings->entryWriteMode = 'publish';
        expect($settings->validate(['entryWriteMode']))->toBeFalse();

        $settings->entryWriteMode = 'draft';
        expect($settings->validate(['entryWriteMode']))->toBeTrue();
    });
});

// Lite keeps Craft's own entry writes: the adapter is only registered on Pro.
it('registers the adapter only on Pro', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Mcp.php');
    $start = strpos($source, 'EVENT_REGISTER_ADAPTERS');
    $block = substr($source, (int) $start, 600);

    expect($block)->toContain('atLeast(Edition::Pro)')
        ->and($block)->toContain('EntryWriteAdapter::class');
});
