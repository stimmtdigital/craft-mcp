<?php

declare(strict_types=1);

use Mcp\Exception\ToolCallException;
use stimmt\craft\Mcp\integrations\formie\FormDefinition;

/**
 * What an agent may change on a Formie form. Notifications and integrations
 * send submissions elsewhere, so a definition can never change them: the
 * failure this guards against is an agent adding a notification that mails
 * every submission to an outside address.
 */
describe('FormDefinition::limit()', function () {
    it('drops notifications from what is imported, and says so', function () {
        $limited = FormDefinition::limit(['title' => 'Contact', 'notifications' => [['handle' => 'leak', 'to' => 'x@evil.test']]], null, null);

        expect($limited['definition'])->not->toHaveKey('notifications')
            ->and($limited['heldBack'])->toContain('notifications');
    });

    it('keeps an existing form\'s integrations whatever the definition says', function () {
        $current = ['hubspot' => ['enabled' => true]];
        $limited = FormDefinition::limit(['settings' => ['integrations' => ['webhook' => ['enabled' => true]]]], 'contact', $current);

        expect($limited['definition']['settings']['integrations'])->toBe($current)
            ->and($limited['heldBack'])->toContain('settings.integrations');
    });

    it('starts a new form without integrations', function () {
        $limited = FormDefinition::limit(['settings' => ['integrations' => ['webhook' => ['enabled' => true]]]], null, null);

        expect($limited['definition']['settings']['integrations'])->toBe([]);
    });

    it('reports nothing held back when the definition leaves both alone', function () {
        $current = ['hubspot' => ['enabled' => true]];

        expect(FormDefinition::limit(['settings' => ['integrations' => $current]], 'contact', $current)['heldBack'])->toBe([]);
    });

    it('reads settings sent as Formie exports them, a JSON string', function () {
        $limited = FormDefinition::limit(['settings' => '{"displayFormTitle":true}'], null, null);

        expect($limited['definition']['settings'])->toBe(['displayFormTitle' => true, 'integrations' => []]);
    });

    it('refuses settings that are not JSON', function () {
        FormDefinition::limit(['settings' => '{nope'], null, null);
    })->throws(ToolCallException::class, 'not valid JSON');

    // The handle picks the form Formie's import updates.
    it('pins the handle of the form being updated', function () {
        expect(FormDefinition::limit(['handle' => 'other'], 'contact', [])['definition']['handle'])->toBe('contact');
    });
});

describe('FormDefinition::summarize() and refusal()', function () {
    $plan = static fn (array $overrides = []): array => FormDefinition::summarize([
        'removals' => ['fields' => [], 'notifications' => []],
        'missingTypes' => [],
        'deniedGroup' => null,
        'warnings' => [],
        'changes' => [],
        ...$overrides,
    ]);

    it('lets a clean plan through', function () use ($plan) {
        expect(FormDefinition::refusal($plan(), false))->toBeNull();
    });

    it('refuses to remove fields, and their submitted values, unless asked to', function () use ($plan) {
        $summary = $plan(['removals' => ['fields' => ['Phone']]]);

        expect(FormDefinition::refusal($summary, false))->toContain('Phone')
            ->and(FormDefinition::refusal($summary, true))->toBeNull();
    });

    it('refuses field types this install does not have', function () use ($plan) {
        expect(FormDefinition::refusal($plan(['missingTypes' => ['verbb\\formie\\fields\\Signature']]), true))->toContain('Signature');
    });

    it('refuses a form group the user may not manage', function () use ($plan) {
        expect(FormDefinition::refusal($plan(['deniedGroup' => 'Internal']), true))->toContain('Internal');
    });

    it('tolerates a plan missing parts', function () {
        expect(FormDefinition::summarize([]))->toMatchArray(['removedFields' => [], 'missingTypes' => [], 'deniedGroup' => null]);
    });
});
