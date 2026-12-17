<?php

declare(strict_types=1);

namespace stimmt\craft\Mcp\integration;

use Craft;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * What a person needs to connect an AI assistant to this site, for the
 * plugin's "AI assistants" page: the server's address, the Claude Code
 * command, and whether the address answers the way an MCP client expects.
 */
final class Connection {
    /** Long enough for a slow proxy, short enough that the page is not left waiting on a dead one. */
    public const int TIMEOUT_SECONDS = 10;

    /**
     * The name Claude Code lists the server under: the site's name as a
     * slug, so two connected Craft sites stay apart.
     */
    public static function serverName(string $systemName): string {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($systemName)), '-');

        return $slug === '' ? 'craft' : $slug;
    }

    public static function claudeCodeCommand(string $name, string $url): string {
        return "claude mcp add --transport http {$name} {$url}";
    }

    /**
     * Sends the request an MCP client opens with, without a token. Craft's
     * server answers 401 with a Bearer challenge, which is how a client
     * learns to start the login. Anything else means something in front of
     * Craft, or Craft itself, will stop the client before the login.
     */
    public static function probe(ClientInterface $client, string $url, bool $withDetail): Check {
        try {
            $response = $client->request('POST', $url, [
                'http_errors' => false,
                'allow_redirects' => false,
                'timeout' => self::TIMEOUT_SECONDS,
                'connect_timeout' => self::TIMEOUT_SECONDS,
                'headers' => ['Accept' => 'application/json, text/event-stream'],
                'json' => [
                    'jsonrpc' => '2.0',
                    'id' => 1,
                    'method' => 'initialize',
                    'params' => [
                        'protocolVersion' => '2025-06-18',
                        'capabilities' => [],
                        'clientInfo' => ['name' => 'craft-mcp-check', 'version' => '1'],
                    ],
                ],
            ]);
        } catch (GuzzleException $exception) {
            // WHY admins only: a network error describes the server's own
            // network (refused, timed out, which address), which is not an
            // editor's business.
            return self::reachability(null, '', $withDetail ? $exception->getMessage() : Craft::t('mcp', 'no answer'), $url);
        }

        return self::reachability($response->getStatusCode(), $response->getHeaderLine('WWW-Authenticate'), null, $url);
    }

    /**
     * Whether the URL's host is one the site's configuration names.
     *
     * WHY: Craft builds the server's URL from the current request's host
     * wherever no base URL is configured, and a request's Host header is the
     * sender's to choose. Probing only configured hosts keeps the check from
     * being pointed at another machine.
     *
     * @param list<string> $baseUrls Configured site and control panel base URLs, environment variables resolved
     */
    public static function isConfiguredHost(string $url, array $baseUrls): bool {
        $origin = self::origin($url);
        if ($origin === null) {
            return false;
        }

        return array_any($baseUrls, static fn (string $baseUrl): bool => !str_contains($baseUrl, '@') && self::origin($baseUrl) === $origin);
    }

    /**
     * Scheme, host and effective port: a configured host on another port is
     * another service. A URL carrying credentials is never one to probe.
     */
    private static function origin(string $url): ?string {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        return $scheme . '://' . strtolower($parts['host']) . ':' . $port;
    }

    public static function unconfiguredHost(): Check {
        return new Check(
            Craft::t('mcp', 'Connection'),
            Level::Warning,
            Craft::t('mcp', 'Not checked: the server address is not on a host set in this site’s configuration.'),
            Craft::t('mcp', 'Set the site’s base URL, or baseCpUrl for the control panel, to a full URL (for example through an environment variable) to enable this check.'),
        );
    }

    public static function reachability(?int $status, string $challenge, ?string $error, string $url): Check {
        $label = Craft::t('mcp', 'Connection');
        $path = (string) (parse_url($url, PHP_URL_PATH) ?? '/');

        if ($error !== null) {
            return new Check(
                $label,
                Level::Warning,
                Craft::t('mcp', 'This server could not reach {url} itself: {error}', ['url' => $url, 'error' => $error]),
                Craft::t('mcp', 'A server is not always allowed to call its own public address, so this can be harmless. Try connecting; if that fails too, ask your developer to look at it.'),
            );
        }

        if ($status === 401 && stripos($challenge, 'bearer') !== false) {
            return new Check($label, Level::Ok, Craft::t('mcp', 'The server answers. Claude or ChatGPT will ask you to log in to Craft when you connect.'));
        }

        if ($status === 405) {
            return new Check(
                $label,
                Level::Error,
                Craft::t('mcp', '{url} refuses the requests AI assistants send (405 Method Not Allowed). A cache or proxy in front of the site, such as Varnish, blocks them before they reach Craft.', ['url' => $url]),
                Craft::t('mcp', 'Ask your host to pass POST requests on {path} and /.well-known/ through to Craft, uncached.', ['path' => $path]),
            );
        }

        return new Check(
            $label,
            Level::Error,
            Craft::t('mcp', '{url} answered {status} where it should ask for a login (401).', ['url' => $url, 'status' => (string) $status]),
            Craft::t('mcp', 'Check that the MCP server is on under Settings → MCP and that nothing in front of Craft (a proxy, firewall or redirect) answers on {path}.', ['path' => $path]),
        );
    }
}
