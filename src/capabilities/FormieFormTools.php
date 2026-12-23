<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\capabilities;

use Craft;
use craft\elements\User;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use stimmt\craft\Mcp\attributes\RequiresEdition;
use stimmt\craft\Mcp\enums\Edition;
use stimmt\craft\Mcp\integrations\formie\FormDefinition;
use stimmt\craft\Mcp\integrations\formie\Forms;
use stimmt\craft\Mcp\integrations\PluginGate;
use stimmt\craft\Mcp\support\Budget;
use Throwable;
use verbb\formie\elements\Form;
use verbb\formie\Formie;
use verbb\formie\helpers\ImportExportHelper;
use verbb\formie\models\ImportResult;
use yii\web\ForbiddenHttpException;

/**
 * Building and changing Formie forms, which Formie's own MCP tools leave
 * read-only.
 *
 * Both tools go through Formie's export and import (the JSON behind Formie →
 * Settings → Import/Export), so the form builder's own code does the saving
 * and the checks: Formie's "Import forms" permission and its per-form and
 * per-group "Manage forms" permissions, for the acting user.
 *
 * Notifications, integrations, redirects and captcha settings are held back
 * (see FormDefinition), and a save shows Formie's dry run first unless it is
 * asked to apply.
 */
final readonly class FormieFormTools {
    /**
     * The first release whose planImport() reports the fields a save would
     * remove, which the removal guard depends on.
     */
    private const string MIN_VERSION = '4.0.7';

    public static function isAvailable(): bool {
        return class_exists(ImportExportHelper::class) && PluginGate::enabledAtLeast('formie', self::MIN_VERSION);
    }

    #[McpTool(
        name: 'stimmt_formie_forms_get',
        title: 'Get a Formie form definition',
        description: 'The full definition of a Formie form: pages, rows, fields with their settings, and form settings, in'
            . ' Formie\'s import/export format. Start here to build or change a form: copy a form that comes close,'
            . ' change what you need and save it with stimmt_formie_forms_save. Field types must be ones this install'
            . ' already uses. Notifications, integrations, redirects and captcha settings are left out; they are'
            . ' managed in the form builder.',
        annotations: new ToolAnnotations(readOnlyHint: true, idempotentHint: true),
    )]
    #[RequiresEdition(Edition::Pro)]
    public function getForm(
        #[Schema(description: 'Form handle.')]
        string $handle,
    ): array {
        $form = Forms::byHandle($handle);
        $this->assertCanManage($form);

        // Only what a save accepts, so a definition copied from here and sent
        // back reports in heldBack nothing but what an agent tried to change.
        $definition = array_intersect_key(
            ImportExportHelper::generateFormExport($form),
            array_flip([...FormDefinition::ALLOWED, 'handle']),
        );
        $definition['settings'] = array_diff_key($this->decode($definition['settings'] ?? []), array_flip(FormDefinition::PROTECTED_SETTINGS));

        return Budget::assert(['handle' => $form->handle, 'definition' => $definition]);
    }

    #[McpTool(
        name: 'stimmt_formie_forms_save',
        title: 'Create or change a Formie form',
        description: 'Create a Formie form, or replace an existing one, from a definition in the format'
            . ' stimmt_formie_forms_get returns. Without apply it only shows what Formie would do (fields added,'
            . ' changed and removed, warnings); show that to the person you work for, then save again with apply.'
            . ' Removing a field deletes what was submitted in it, so it is refused unless allowFieldRemoval is set.'
            . ' Notifications, integrations, redirects and captcha settings are never changed here: an update keeps'
            . ' the form\'s own, a new form gets Formie\'s defaults. Only existing templates, groups and statuses can'
            . ' be used. A new form appears on the site only once someone adds it to a page.',
        annotations: new ToolAnnotations(destructiveHint: true, idempotentHint: true, openWorldHint: false),
    )]
    #[RequiresEdition(Edition::Pro)]
    public function saveForm(
        #[Schema(type: 'object', description: 'The form definition, as stimmt_formie_forms_get returns it under "definition". Needs title and handle for a new form.', additionalProperties: true)]
        array $definition,
        #[Schema(description: 'Handle of the form to replace. Omit to create a new form.')]
        ?string $handle = null,
        #[Schema(description: 'Save for real. Without it, nothing is saved and Formie\'s plan is returned.')]
        bool $apply = false,
        #[Schema(description: 'Allow the save to remove fields, and every value submitted in them. Only after the person you work for confirmed it.')]
        bool $allowFieldRemoval = false,
    ): array {
        $existing = $this->target($definition, $handle);

        $limited = FormDefinition::limit($definition, $existing === null ? null : ImportExportHelper::generateFormExport($existing), $existing?->handle);
        $summary = FormDefinition::summarize($this->plan($limited['definition'], $existing));
        $refusal = FormDefinition::refusal($summary, $allowFieldRemoval);

        $result = [
            'action' => $existing === null ? 'create' : 'update',
            'heldBack' => $limited['heldBack'],
            'plan' => $summary,
        ];

        if ($refusal !== null) {
            throw new ToolCallException($refusal);
        }

        if (!$apply) {
            return Budget::assert([...$result, 'saved' => false, 'next' => 'Show the plan, then call again with apply: true.']);
        }

        $import = $this->import($limited['definition'], $existing);

        return Budget::assert([
            ...$result,
            'saved' => true,
            'form' => ['id' => (int) $import->form->id, 'handle' => $import->form->handle, 'title' => $import->form->title, 'cpEditUrl' => $import->form->getCpEditUrl()],
            'warnings' => array_values(array_map(strval(...), $import->warnings)),
        ]);
    }

    /**
     * The form a save replaces, checked for the user, or null for a new
     * form whose handle is checked to be free.
     *
     * @param array<string, mixed> $definition
     */
    private function target(array $definition, ?string $handle): ?Form {
        if ($handle === null) {
            $this->assertNewHandle($definition);

            return null;
        }

        $form = Forms::byHandle($handle);
        $this->assertCanManage($form);

        return $form;
    }

    /**
     * @param array<string, mixed> $definition
     * @return array<string, mixed>
     */
    private function plan(array $definition, ?Form $existing): array {
        try {
            return ImportExportHelper::planImport($definition, $existing, $this->user());
        } catch (Throwable $exception) {
            throw new ToolCallException('Formie could not read the definition: ' . $exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @param array<string, mixed> $definition
     */
    private function import(array $definition, ?Form $existing): ImportResult {
        try {
            return ImportExportHelper::importForUser($definition, $existing, $this->user());
        } catch (ForbiddenHttpException $exception) {
            throw new ToolCallException($exception->getMessage() . ' Ask an administrator for Formie\'s "Import forms" and "Manage forms" permissions.', 0, $exception);
        } catch (Throwable $exception) {
            throw new ToolCallException('Formie did not save the form: ' . $exception->getMessage(), 0, $exception);
        }
    }

    /**
     * Formie's export stores settings as a JSON string.
     *
     * @return array<string, mixed>
     */
    private function decode(mixed $settings): array {
        $settings = is_string($settings) ? json_decode($settings, true) : $settings;

        return is_array($settings) ? $settings : [];
    }

    /**
     * Formie's import updates a form with the same handle it finds, so a
     * create that names a taken handle would quietly replace that form.
     *
     * @param array<string, mixed> $definition
     */
    private function assertNewHandle(array $definition): void {
        $handle = $definition['handle'] ?? null;
        if (!is_string($handle) || $handle === '') {
            throw new ToolCallException('A new form needs definition.handle.');
        }

        if (Formie::$plugin->getForms()->getFormByHandle($handle) !== null) {
            throw new ToolCallException("A form with the handle '{$handle}' already exists. Pass handle: '{$handle}' to change it, or choose another handle.");
        }
    }

    private function assertCanManage(Form $form): void {
        if (!Formie::$plugin->getPermissions()->canManageForm($this->user(), $form)) {
            throw new ToolCallException("You may not manage the form '{$form->handle}'.");
        }
    }

    private function user(): User {
        $user = Craft::$app->getUser()->getIdentity();
        if (!$user instanceof User) {
            throw new ToolCallException('Saving a form needs a signed-in Craft user.');
        }

        return $user;
    }
}
