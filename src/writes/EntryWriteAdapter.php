<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\writes;

use Craft;
use craft\base\ElementInterface;
use craft\elements\User;
use craft\fields\BaseRelationField;
use craft\mcp\Authorization;
use craft\mcp\elements\adapters\EntryAdapter;
use Mcp\Exception\ToolCallException;
use Override;
use stimmt\craft\Mcp\elements\refs\Keys;
use stimmt\craft\Mcp\elements\WriteMode;
use stimmt\craft\Mcp\Mcp;
use Throwable;

/**
 * Craft's own entries adapter, with the three things agents that write
 * content need on the Pro edition:
 *
 * - entryWriteMode 'draft': elements_create and elements_update put the
 *   change on a draft instead of the live entry. 'live' (the default) is
 *   Craft's behaviour, and writeMode overrides it for one call.
 * - expectedDateUpdated on elements_update refuses a write when the entry
 *   changed after the agent read it.
 * - Relation fields accept natural keys ({"section","slug"} and the rest)
 *   wherever Craft's tools take an element id.
 *
 * Registered under Craft's own handle, 'entries', so it replaces Craft's
 * adapter rather than adding a second way to write entries. Everything it
 * does not change is Craft's.
 */
class EntryWriteAdapter extends EntryAdapter {
    private const string MODE = 'writeMode';

    private const string EXPECTED = 'expectedDateUpdated';

    #[Override]
    protected function createAttributesSchema(): array {
        return $this->withProperties(parent::createAttributesSchema(), [
            self::MODE => $this->modeProperty(),
        ]);
    }

    #[Override]
    protected function updateAttributesSchema(): array {
        return $this->withProperties(parent::updateAttributesSchema(), [
            self::MODE => $this->modeProperty(),
            self::EXPECTED => [
                'type' => 'string',
                'description' => 'The dateUpdated elements_get returned. The update is refused if the entry changed since.',
            ],
        ]);
    }

    #[Override]
    protected function notes(): array {
        $mode = WriteModes::resolve(null, Mcp::settings()->entryWriteMode);

        return [
            ...parent::notes(),
            $mode === WriteMode::Draft
                ? 'On this install entry writes land as drafts: elements_create makes an unpublished draft and elements_update a draft of the entry, for a person to review. Pass attributes.writeMode "live" to write the live entry instead.'
                : 'Pass attributes.writeMode "draft" to put an entry write on a draft for review instead of the live entry.',
            'elements_update accepts attributes.expectedDateUpdated, the dateUpdated you read, and refuses the write if the entry changed since.',
            'Relation fields accept natural keys as well as ids: an entry as {"section","slug"}, an asset as {"volume","filename"}, a category or tag as {"group","slug"}, a user as {"username"}.',
        ];
    }

    #[Override]
    public function create(array $attributes, array $fields, User $actor): array {
        $mode = WriteModes::resolve($this->pull($attributes, self::MODE), Mcp::settings()->entryWriteMode);

        return $mode === WriteMode::Draft
            ? parent::createUnpublishedDraft($attributes, $fields, $actor)
            : parent::create($attributes, $fields, $actor);
    }

    #[Override]
    public function update(ElementInterface $element, array $attributes, array $fields, User $actor): array {
        $mode = WriteModes::resolve($this->pull($attributes, self::MODE), Mcp::settings()->entryWriteMode);
        Conflict::assertUnchanged($this->pull($attributes, self::EXPECTED), $element->dateUpdated);

        if ($mode === WriteMode::Live || $element->getIsDraft() || $element->getIsRevision()) {
            return parent::update($element, $attributes, $fields, $actor);
        }

        return $this->updateOnNewDraft($element, $attributes, $fields, $actor);
    }

    #[Override]
    public function prepareValidation(ElementInterface $element, array $attributes, array $fields, User $actor): void {
        parent::prepareValidation($element, array_diff_key($attributes, [self::MODE => true, self::EXPECTED => true]), $fields, $actor);
    }

    /**
     * Natural keys become ids before Craft validates the values against the
     * field's own schema, which only knows ids.
     */
    #[Override]
    protected function setFieldValues(ElementInterface $element, array $fields): void {
        $site = $element->getSite()->handle;
        $keys = new Keys();

        parent::setFieldValues($element, RelationKeys::translate(
            $fields,
            $this->relationTypes($element),
            static fn (string $type, array $key) => $keys->resolve($type, $key, $site),
        ));
    }

    /**
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private function updateOnNewDraft(ElementInterface $entry, array $attributes, array $fields, User $actor): array {
        if (!Authorization::allows($actor, 'createDrafts', $entry)) {
            throw new ToolCallException('You are not authorized to create drafts of this entry, and this install writes entries as drafts.');
        }

        $draft = Craft::$app->getDrafts()->createDraft($entry, $actor->id);

        try {
            return parent::update($draft, $attributes, $fields, $actor);
        } catch (Throwable $exception) {
            // A refused write leaves no empty draft behind.
            Craft::$app->getElements()->deleteElement($draft, true);

            throw $exception;
        }
    }

    /**
     * @return array<string, class-string>
     */
    private function relationTypes(ElementInterface $element): array {
        $types = [];
        foreach ($element->getFieldLayout()?->getCustomFields() ?? [] as $field) {
            if ($field instanceof BaseRelationField) {
                $types[(string) $field->handle] = $field::elementType();
            }
        }

        return $types;
    }

    /**
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private function withProperties(array $schema, array $properties): array {
        $schema['properties'] = [...($schema['properties'] ?? []), ...$properties];

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    private function modeProperty(): array {
        return [
            'type' => 'string',
            'enum' => ['draft', 'live'],
            'description' => 'Write this change to a draft or to the live entry. Defaults to the install\'s entryWriteMode setting.',
        ];
    }

    /**
     * Takes one of this adapter's own attributes out before Craft configures
     * the entry with the rest, which would reject a property it does not have.
     *
     * @param array<string, mixed> $attributes
     */
    private function pull(array &$attributes, string $key): mixed {
        $value = $attributes[$key] ?? null;
        unset($attributes[$key]);

        return $value;
    }
}
