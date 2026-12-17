<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\integration;

use Mcp\Capability\Attribute\McpTool;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;

/**
 * What the plugin's settings screen needs beyond the stored settings: which
 * settings it may not change here, and the tools that can be disabled.
 */
final class SettingsForm {
    /**
     * Why a setting cannot be changed on this screen, keyed by setting.
     *
     * config/craft-mcp.php wins over the control panel, as Craft's own config
     * files do; and production turns the dangerous tools off unless that file
     * turns them on, whatever the control panel stored.
     *
     * @param list<string> $fileKeys settings config/craft-mcp.php sets for this environment
     * @return array<string, string>
     */
    public static function overrides(array $fileKeys, bool $production): array {
        $overrides = [];
        foreach ($fileKeys as $key) {
            $overrides[$key] = 'Set in config/craft-mcp.php, which overrides this screen.';
        }

        if ($production && !isset($overrides['enableDangerousTools'])) {
            $overrides['enableDangerousTools'] = 'Off in production unless config/craft-mcp.php turns it on.';
        }

        return $overrides;
    }

    /**
     * Every stimmt_ tool name, as checkbox options, sorted.
     *
     * @param list<class-string> $classes
     * @return list<array{label: string, value: string}>
     */
    public static function toolOptions(array $classes): array {
        $names = array_merge(...array_map(self::toolNames(...), $classes));
        sort($names);

        return array_map(static fn (string $name): array => ['label' => $name, 'value' => $name], array_values(array_unique($names)));
    }

    /**
     * @param class-string $class
     * @return list<string>
     */
    private static function toolNames(string $class): array {
        $attributes = array_merge(...array_map(
            static fn (ReflectionMethod $method): array => $method->getAttributes(McpTool::class),
            (new ReflectionClass($class))->getMethods(),
        ));

        return array_map(static fn (ReflectionAttribute $attribute): string => (string) $attribute->newInstance()->name, $attributes);
    }
}
