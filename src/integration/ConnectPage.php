<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\integration;

use Craft;
use craft\helpers\App;
use craft\mcp\Settings as CraftMcpSettings;

/**
 * What the Connect and Status tabs of the plugin's settings screen show, and
 * where the connection check may send its request.
 */
final class ConnectPage {
    /**
     * @return array{enabled: bool, url: string, claudeCode: string}
     */
    public static function variables(): array {
        $craft = self::craftSettings();
        $url = self::serverUrl();

        return [
            'enabled' => $craft->enabled,
            'url' => $url,
            'claudeCode' => Connection::claudeCodeCommand(Connection::serverName(Craft::$app->getSystemName()), $url),
        ];
    }

    /**
     * The address clients sign in with: Craft's authorization endpoint.
     */
    public static function serverUrl(): string {
        $craft = self::craftSettings();

        return $craft->url($craft->authorizationRoute);
    }

    public static function isEnabled(): bool {
        return self::craftSettings()->enabled;
    }

    /**
     * The site and control panel base URLs as configured, with environment
     * variables read but aliases such as @web left alone: an alias resolves
     * from the current request, which is what the host check guards against.
     *
     * @return list<string>
     */
    public static function configuredBaseUrls(): array {
        $raw = [Craft::$app->getConfig()->getGeneral()->baseCpUrl];
        foreach (Craft::$app->getSites()->getAllSites() as $site) {
            $raw[] = $site->getBaseUrl(false);
        }

        $urls = [];
        foreach ($raw as $value) {
            $value = is_string($value) && str_starts_with($value, '$') ? App::env(substr($value, 1)) : $value;
            if (is_string($value) && $value !== '') {
                $urls[] = $value;
            }
        }

        return $urls;
    }

    private static function craftSettings(): CraftMcpSettings {
        return Craft::$app->get('mcp')->getSettings();
    }
}
