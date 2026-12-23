<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\integrations\formie;

use Mcp\Exception\ToolCallException;
use verbb\formie\elements\Form;
use verbb\formie\Formie;

/**
 * Finding a Formie form by the handle an agent passed.
 */
final class Forms {
    /**
     * A handle that matches nothing is refused with the handles there are,
     * so the agent can correct itself in one step.
     */
    public static function byHandle(string $handle): Form {
        $form = Formie::$plugin->getForms()->getFormByHandle($handle);
        if ($form !== null) {
            return $form;
        }

        $handles = array_map(
            static fn (Form $form): string => (string) $form->handle,
            Formie::$plugin->getForms()->getAllForms(),
        );

        throw new ToolCallException(
            "Form '{$handle}' not found. "
            . ($handles === [] ? 'This install has no forms.' : 'Available handles: ' . implode(', ', $handles) . '.'),
        );
    }
}
