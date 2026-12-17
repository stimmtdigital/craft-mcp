<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\controllers;

use Craft;
use craft\web\Controller;
use stimmt\craft\Mcp\integration\Connection;
use stimmt\craft\Mcp\integration\ConnectPage;
use yii\web\Response;

/**
 * The connection check on the Status tab of the plugin's settings screen.
 */
final class ConnectController extends Controller {
    public function actionCheck(): Response {
        $this->requirePostRequest();
        $this->requireAcceptsJson();
        // The settings screen is admin-only, read-only where admin changes are off.
        $this->requireAdmin(false);

        if (!ConnectPage::isEnabled()) {
            return $this->asJson(['level' => 'error', 'message' => Craft::t('mcp', 'The MCP server is off.'), 'fix' => null]);
        }

        $url = ConnectPage::serverUrl();
        $check = Connection::isConfiguredHost($url, ConnectPage::configuredBaseUrls())
            ? Connection::probe(Craft::createGuzzleClient(), $url, true)
            : Connection::unconfiguredHost();

        return $this->asJson(['level' => $check->level->value, 'message' => $check->message, 'fix' => $check->fix]);
    }
}
