<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\integrations\formie;

use JsonException;
use Mcp\Exception\ToolCallException;

/**
 * A Formie form definition, in the format of Formie's own export and import,
 * limited to what an agent may change: the form's title, pages, fields and
 * how it looks and behaves on the page.
 *
 * WHY an allowlist: notifications, integrations, redirects and captchas all
 * decide where a submission or a visitor goes. An agent acting on text it
 * read elsewhere could otherwise mail every submission to an outside address,
 * switch on a webhook, send visitors to another site after they submit, or
 * turn off spam protection, and each of those is live with the form. Formie's
 * format can carry them in more places than one (per-site overrides carry
 * notifications too), so only listed keys pass and everything else keeps
 * what a person set in the form builder.
 */
final class FormDefinition {
    /** Top-level keys a definition may set. */
    public const array ALLOWED = [
        'title',
        'pages',
        'settings',
        'userDeletedAction',
        'fileUploadsAction',
        'dataRetention',
        'dataRetentionValue',
        'formTemplate',
        'formTemplateUid',
        'dependencies',
        'schemaVersion',
        'formieVersion',
    ];

    /**
     * Settings that send submissions or visitors elsewhere, or guard the
     * form against spam. An update keeps the form's own; a new form gets
     * Formie's defaults.
     */
    public const array PROTECTED_SETTINGS = [
        'integrations',
        'integrationDispatch',
        'disableCaptchas',
        'redirectUrl',
        'redirectRules',
        'enableRedirectRules',
        'pageRedirectUrl',
        'submitActionUrl',
        'completionRedirectSource',
    ];

    /**
     * Dependencies a definition may point at: the form's template, group
     * and statuses. Email and PDF templates belong to notifications.
     */
    private const array DEPENDENCY_KINDS = ['form', 'group', 'submissionStatus', 'formStatus'];

    /**
     * @param array<string, mixed> $definition As sent by the agent
     * @param array<string, mixed>|null $current The form's own export on an update, null on a create
     * @return array{definition: array<string, mixed>, heldBack: list<string>}
     */
    public static function limit(array $definition, ?array $current, ?string $handle): array {
        $heldBack = array_values(array_map(strval(...), array_diff(array_keys($definition), [...self::ALLOWED, 'handle'])));

        $limited = $current === null ? [] : self::withoutUnmanaged($current);
        foreach (self::ALLOWED as $key) {
            if (array_key_exists($key, $definition)) {
                $limited[$key] = $definition[$key];
            }
        }

        [$settings, $protectedChanges] = self::protectSettings(
            self::settings($definition['settings'] ?? []),
            self::settings($current['settings'] ?? []),
        );
        $limited['settings'] = $settings;
        $limited['dependencies'] = self::dependencies($limited['dependencies'] ?? []);
        $limited['handle'] = $handle ?? ($definition['handle'] ?? null);

        $heldBack = [...$heldBack, ...$protectedChanges];
        sort($heldBack);

        return ['definition' => $limited, 'heldBack' => $heldBack];
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $current
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private static function protectSettings(array $settings, array $current): array {
        $changed = [];
        foreach (self::PROTECTED_SETTINGS as $key) {
            if (array_key_exists($key, $settings) && $settings[$key] !== ($current[$key] ?? null)) {
                $changed[] = "settings.{$key}";
            }
            unset($settings[$key]);
            if (array_key_exists($key, $current)) {
                $settings[$key] = $current[$key];
            }
        }
        $settings['integrations'] ??= [];

        return [$settings, $changed];
    }

    /**
     * @return list<mixed>
     */
    private static function dependencies(mixed $dependencies): array {
        if (!is_array($dependencies)) {
            return [];
        }

        return array_values(array_filter(
            $dependencies,
            static fn (mixed $dependency): bool => is_array($dependency) && in_array($dependency['kind'] ?? null, self::DEPENDENCY_KINDS, true),
        ));
    }

    /**
     * The form's own export, minus what a save must leave alone. Formie
     * leaves notifications and site overrides untouched when the import
     * does not carry them.
     *
     * @param array<string, mixed> $current
     * @return array<string, mixed>
     */
    private static function withoutUnmanaged(array $current): array {
        unset($current['notifications'], $current['siteOverrides'], $current['fieldSiteOverrides']);

        return $current;
    }

    /**
     * Formie's export carries settings as a JSON string; an agent is as
     * likely to send an object.
     *
     * @return array<string, mixed>
     */
    private static function settings(mixed $settings): array {
        if (is_string($settings)) {
            try {
                $settings = $settings === '' ? [] : json_decode($settings, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new ToolCallException('definition.settings is not valid JSON: ' . $exception->getMessage(), 0, $exception);
            }
        }

        if (!is_array($settings)) {
            throw new ToolCallException('definition.settings must be an object.');
        }

        /** @var array<string, mixed> $settings */
        return $settings;
    }

    /**
     * What Formie's dry run (ImportExportHelper::planImport) found, in the
     * parts that decide whether to go ahead.
     *
     * WHY a plan without its removals is refused rather than read as none:
     * Formie before 4.0.7 does not report them, and a guard that passes when
     * it cannot see would let a save delete submitted values unasked.
     *
     * @param array<string, mixed> $plan
     * @return array{removedFields: list<string>, missingTypes: list<string>, deniedGroup: ?string, newResources: list<string>, warnings: list<string>, changes: array<array-key, mixed>}
     */
    public static function summarize(array $plan): array {
        $removals = $plan['removals'] ?? null;
        $changes = $plan['changes'] ?? null;
        if (!is_array($removals) || !is_array($changes) || !array_key_exists('removed', $changes)) {
            throw new ToolCallException('Formie\'s dry run did not say which fields a save would remove, so nothing was saved. Update Formie to 4.0.7 or later.');
        }

        // Formie names removed fields by label; fall back to its uids so a removal is never missed.
        $removed = self::strings($removals['fields'] ?? []);

        return [
            'removedFields' => $removed !== [] ? $removed : self::strings($changes['removed']),
            'missingTypes' => self::strings($plan['missingTypes'] ?? []),
            'deniedGroup' => is_string($plan['deniedGroup'] ?? null) ? $plan['deniedGroup'] : null,
            'newResources' => self::newResources($plan['dependencies'] ?? []),
            'warnings' => self::strings($plan['warnings'] ?? []),
            'changes' => $changes,
        ];
    }

    /**
     * Why the save may not go ahead, or null when it may. A removed field
     * takes its submitted values with it, so it needs to be asked for.
     *
     * @param array{removedFields: list<string>, missingTypes: list<string>, deniedGroup: ?string, newResources: list<string>} $summary
     */
    public static function refusal(array $summary, bool $allowFieldRemoval): ?string {
        if ($summary['deniedGroup'] !== null) {
            return "You may not move this form into the form group '{$summary['deniedGroup']}'.";
        }

        if ($summary['missingTypes'] !== []) {
            return 'This install has no field types ' . implode(', ', $summary['missingTypes'])
                . '. Use field types an existing form on this site uses (see stimmt_formie_forms_get).';
        }

        if ($summary['newResources'] !== []) {
            return 'This would create ' . implode(', ', $summary['newResources'])
                . '. A form may only use templates, groups and statuses that exist; create those in Formie\'s settings.';
        }

        if ($summary['removedFields'] !== [] && !$allowFieldRemoval) {
            return 'This would remove the fields ' . implode(', ', $summary['removedFields'])
                . ', and every value submitted in them. Confirm with the person you work for, then save again with allowFieldRemoval.';
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private static function newResources(mixed $dependencies): array {
        if (!is_array($dependencies)) {
            return [];
        }

        $new = array_filter($dependencies, static fn (mixed $resource): bool => is_array($resource) && ($resource['action'] ?? null) === 'create');

        return array_values(array_map(
            static fn (array $resource): string => ($resource['kind'] ?? 'resource') . " '" . ($resource['handle'] ?? '') . "'",
            $new,
        ));
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array {
        if (!is_array($values)) {
            return [];
        }

        return array_values(array_map(strval(...), array_filter($values, is_scalar(...))));
    }
}
