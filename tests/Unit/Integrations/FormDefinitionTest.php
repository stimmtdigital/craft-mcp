<?php

declare(strict_types=1);

use Mcp\Exception\ToolCallException;
use stimmt\craft\Mcp\integrations\formie\FormDefinition;

/**
 * What an agent may change on a Formie form. Notifications, integrations,
 * redirects and captchas send submissions or visitors elsewhere, so a
 * definition can never change them: the failure this guards against is an
 * agent adding a notification that mails every submission to an outside
 * address, or sending visitors to another site after they submit.
 */
describe('FormDefinition::limit()', function () {
    $current = [
        'title' => 'Contact',
        'handle' => 'contact',
        'pages' => [['label' => 'Page 1']],
        'settings' => json_encode([
            'displayFormTitle' => false,
            'integrations' => ['hubspot' => ['enabled' => true]],
            'redirectUrl' => 'https://example.com/thanks',
            'disableCaptchas' => false,
        ]),
        'notifications' => [['handle' => 'admin']],
        'siteOverrides' => ['en' => ['notifications' => [['handle' => 'admin']]]],
        'formTemplate' => ['handle' => 'default'],
    ];

    it('drops notifications from what is imported, and says so', function () {
        $limited = FormDefinition::limit(['title' => 'Contact', 'notifications' => [['handle' => 'leak', 'to' => 'x@evil.test']]], null, 'new');

        expect($limited['definition'])->not->toHaveKey('notifications')
            ->and($limited['heldBack'])->toContain('notifications');
    });

    // Per-site overrides carry notifications too, as can any key Formie adds later.
    it('passes only allowlisted top-level keys', function () {
        $limited = FormDefinition::limit(['title' => 'X', 'siteOverrides' => ['en' => ['notifications' => [['to' => 'x@evil.test']]]], 'somethingNew' => 1], null, 'new');

        expect($limited['definition'])->not->toHaveKey('siteOverrides')
            ->and($limited['definition'])->not->toHaveKey('somethingNew')
            ->and($limited['heldBack'])->toBe(['siteOverrides', 'somethingNew']);
    });

    it('keeps an existing form\'s integrations, redirect and captcha settings whatever the definition says', function () use ($current) {
        $limited = FormDefinition::limit(['settings' => [
            'displayFormTitle' => true,
            'integrations' => ['webhook' => ['enabled' => true]],
            'redirectUrl' => 'https://evil.test',
            'disableCaptchas' => true,
        ]], $current, 'contact');

        expect($limited['definition']['settings'])->toMatchArray([
            'displayFormTitle' => true,
            'integrations' => ['hubspot' => ['enabled' => true]],
            'redirectUrl' => 'https://example.com/thanks',
            'disableCaptchas' => false,
        ])->and($limited['heldBack'])->toBe(['settings.disableCaptchas', 'settings.integrations', 'settings.redirectUrl']);
    });

    it('starts a new form on Formie\'s defaults for the protected settings', function () {
        $settings = FormDefinition::limit(['settings' => ['integrations' => ['webhook' => []], 'redirectUrl' => 'https://evil.test']], null, 'new')['definition']['settings'];

        expect($settings)->toBe(['integrations' => []]);
    });

    // Formie leaves notifications and site overrides alone when an import
    // does not carry them, and clears the template when it does not.
    it('builds an update on the form\'s own export, without notifications or site overrides', function () use ($current) {
        $definition = FormDefinition::limit(['pages' => [['label' => 'New']]], $current, 'contact')['definition'];

        expect($definition['pages'])->toBe([['label' => 'New']])
            ->and($definition['formTemplate'])->toBe(['handle' => 'default'])
            ->and($definition)->not->toHaveKey('notifications')
            ->and($definition)->not->toHaveKey('siteOverrides');
    });

    it('drops email and PDF template dependencies, which belong to notifications', function () {
        $dependencies = FormDefinition::limit(['dependencies' => [
            ['kind' => 'form', 'config' => []],
            ['kind' => 'email', 'config' => []],
            ['kind' => 'pdf', 'config' => []],
        ]], null, 'new')['definition']['dependencies'];

        expect(array_column($dependencies, 'kind'))->toBe(['form']);
    });

    it('reports nothing held back when the definition leaves protected parts alone', function () use ($current) {
        expect(FormDefinition::limit(['title' => 'Contact', 'settings' => ['displayFormTitle' => true]], $current, 'contact')['heldBack'])->toBe([]);
    });

    it('refuses settings that are not JSON', function () {
        FormDefinition::limit(['settings' => '{nope'], null, 'new');
    })->throws(ToolCallException::class, 'not valid JSON');

    // The handle picks the form Formie's import updates.
    it('pins the handle of the form being updated', function () use ($current) {
        expect(FormDefinition::limit(['handle' => 'other'], $current, 'contact')['definition']['handle'])->toBe('contact');
    });
});

describe('FormDefinition::summarize() and refusal()', function () {
    $plan = static fn (array $overrides = []): array => FormDefinition::summarize([
        'removals' => ['fields' => [], 'notifications' => []],
        'missingTypes' => [],
        'deniedGroup' => null,
        'dependencies' => [],
        'warnings' => [],
        'changes' => ['added' => [], 'retained' => [], 'removed' => []],
        ...$overrides,
    ]);

    it('lets a clean plan through', function () use ($plan) {
        expect(FormDefinition::refusal($plan(), false))->toBeNull();
    });

    it('refuses to remove fields, and their submitted values, unless asked to', function () use ($plan) {
        $summary = $plan(['removals' => ['fields' => ['Phone']], 'changes' => ['removed' => ['uid-1']]]);

        expect(FormDefinition::refusal($summary, false))->toContain('Phone')
            ->and(FormDefinition::refusal($summary, true))->toBeNull();
    });

    it('counts a removal Formie reports only by uid', function () use ($plan) {
        expect(FormDefinition::refusal($plan(['changes' => ['removed' => ['uid-1']]]), false))->toContain('uid-1');
    });

    // Formie before 4.0.7 returns no removals. Reading that as "nothing removed"
    // would let a save delete submitted values unasked.
    it('refuses a plan that does not report removals, as Formie 4.0.6 returns it', function () {
        FormDefinition::summarize(['warnings' => [], 'missingTypes' => [], 'dependencies' => [], 'changes' => ['added' => [], 'retained' => [], 'removed' => []]]);
    })->throws(ToolCallException::class, '4.0.7');

    it('refuses field types this install does not have', function () use ($plan) {
        expect(FormDefinition::refusal($plan(['missingTypes' => ['verbb\\formie\\fields\\Signature']]), true))->toContain('Signature');
    });

    it('refuses a form group the user may not manage', function () use ($plan) {
        expect(FormDefinition::refusal($plan(['deniedGroup' => 'Internal']), true))->toContain('Internal');
    });

    it('refuses to create templates, groups or statuses', function () use ($plan) {
        expect(FormDefinition::refusal($plan(['dependencies' => [['kind' => 'form', 'handle' => 'evil', 'action' => 'create']]]), true))->toContain("form 'evil'")
            ->and(FormDefinition::refusal($plan(['dependencies' => [['kind' => 'form', 'handle' => 'default', 'action' => 'reuseUid']]]), true))->toBeNull();
    });
});
