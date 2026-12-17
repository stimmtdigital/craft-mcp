<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\controllers;

use Craft;
use craft\elements\User;
use craft\helpers\App;
use craft\mcp\Settings as CraftMcpSettings;
use craft\web\Controller;
use stimmt\craft\Mcp\integration\Connection;
use stimmt\craft\Mcp\integration\Status;
use yii\web\Response;

/**
 * The "AI assistants" page: how someone with control panel access connects
 * Claude, ChatGPT or Claude Code to this site, and whether it will work.
 *
 * WHY a page of its own and not the plugin settings: settings are for admins,
 * and the people connecting an assistant are mostly editors. They reach this
 * page with the plugin's access permission; the setup checks, which talk about
 * config files, are shown to admins only.
 */
final class ConnectController extends Controller {
    public const string PERMISSION = 'accessPlugin-mcp';

    public function actionIndex(): Response {
        $this->requirePermission(self::PERMISSION);

        $craft = $this->craftSettings();
        $url = $craft->url($craft->authorizationRoute);

        return $this->renderTemplate('mcp/connect', [
            'enabled' => $craft->enabled,
            'url' => $url,
            'claudeCode' => Connection::claudeCodeCommand(Connection::serverName(Craft::$app->getSystemName()), $url),
            'checks' => $this->isAdmin() ? Status::run() : [],
        ]);
    }

    public function actionCheck(): Response {
        $this->requirePostRequest();
        $this->requireAcceptsJson();
        $this->requirePermission(self::PERMISSION);

        $craft = $this->craftSettings();
        if (!$craft->enabled) {
            return $this->asJson(['level' => 'error', 'message' => Craft::t('mcp', 'The MCP server is off.'), 'fix' => null]);
        }

        $url = $craft->url($craft->authorizationRoute);
        $check = Connection::isConfiguredHost($url, $this->configuredBaseUrls())
            ? Connection::probe(Craft::createGuzzleClient(), $url, $this->isAdmin())
            : Connection::unconfiguredHost();

        return $this->asJson(['level' => $check->level->value, 'message' => $check->message, 'fix' => $check->fix]);
    }

    /**
     * The site and control panel base URLs as configured, with environment
     * variables read but aliases such as @web left alone: an alias resolves
     * from the current request, which is what the host check guards against.
     *
     * @return list<string>
     */
    private function configuredBaseUrls(): array {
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

    private function isAdmin(): bool {
        $user = Craft::$app->getUser()->getIdentity();

        return $user instanceof User && $user->admin;
    }

    private function craftSettings(): CraftMcpSettings {
        return Craft::$app->get('mcp')->getSettings();
    }
}
