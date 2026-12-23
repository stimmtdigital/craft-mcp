<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\integrations\formie;

use JsonException;
use Mcp\Exception\ToolCallException;

/**
 * A Formie form definition, in the format of Formie's own export and import,
 * limited to what an agent may change: the form's pages, fields and
 * settings.
 *
 * WHY notifications and integrations are held back: both send submissions
 * somewhere. An agent acting on text it read elsewhere could add a
 * notification that mails every submission to an outside address, or switch
 * on a CRM or webhook integration, and either goes live with the form. They
 * stay as a person set them in the form builder: an update keeps the form's
 * current ones, a new form starts without.
 */
final class FormDefinition {
    /** Keys removed from what is sent, so the import leaves the form's own as they are. */
    public const array HELD_BACK = ['notifications'];

    /**
     * @param array<string, mixed> $definition As sent by the agent
     * @param array<string, mixed>|null $currentIntegrations The form's integration settings on an update, null on a create
     * @return array{definition: array<string, mixed>, heldBack: list<string>}
     */
    public static function limit(array $definition, ?string $handle, ?array $currentIntegrations): array {
        $heldBack = array_values(array_filter(self::HELD_BACK, static fn (string $key): bool => array_key_exists($key, $definition)));
        foreach ($heldBack as $key) {
            unset($definition[$key]);
        }

        $settings = self::settings($definition['settings'] ?? []);
        if (($settings['integrations'] ?? []) !== ($currentIntegrations ?? [])) {
            $heldBack[] = 'settings.integrations';
        }
        $settings['integrations'] = $currentIntegrations ?? [];
        $definition['settings'] = $settings;

        if ($handle !== null) {
            $definition['handle'] = $handle;
        }

        return ['definition' => $definition, 'heldBack' => $heldBack];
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
     * @param array<string, mixed> $plan
     * @return array{removedFields: list<string>, missingTypes: list<string>, deniedGroup: ?string, warnings: list<string>, changes: mixed}
     */
    public static function summarize(array $plan): array {
        $removals = is_array($plan['removals'] ?? null) ? $plan['removals'] : [];

        return [
            'removedFields' => self::strings($removals['fields'] ?? []),
            'missingTypes' => self::strings($plan['missingTypes'] ?? []),
            'deniedGroup' => is_string($plan['deniedGroup'] ?? null) ? $plan['deniedGroup'] : null,
            'warnings' => self::strings($plan['warnings'] ?? []),
            'changes' => $plan['changes'] ?? [],
        ];
    }

    /**
     * Why the save may not go ahead, or null when it may. A removed field
     * takes its submitted values with it, so it needs to be asked for.
     *
     * @param array{removedFields: list<string>, missingTypes: list<string>, deniedGroup: ?string} $summary
     */
    public static function refusal(array $summary, bool $allowFieldRemoval): ?string {
        if ($summary['deniedGroup'] !== null) {
            return "You may not move this form into the form group '{$summary['deniedGroup']}'.";
        }

        if ($summary['missingTypes'] !== []) {
            return 'This install has no field types ' . implode(', ', $summary['missingTypes'])
                . '. Use field types an existing form on this site uses (see stimmt_formie_forms_get).';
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
    private static function strings(mixed $values): array {
        if (!is_array($values)) {
            return [];
        }

        return array_values(array_map(strval(...), array_filter($values, is_scalar(...))));
    }
}
