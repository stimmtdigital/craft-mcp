<?php

declare(strict_types=1);

require_once __DIR__ . '/../../Fixtures/CraftStub.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use stimmt\craft\Mcp\integration\Connection;
use stimmt\craft\Mcp\integration\Level;

/**
 * The "AI assistants" page tells a client what to paste where, and checks the
 * address before they try. A wrong answer here sends someone through a
 * connector setup that cannot work, with nothing on screen saying why.
 */
describe('Connection::serverName()', function () {
    it('slugs the site name, so two connected sites stay apart in Claude Code', function (string $systemName, string $expected) {
        expect(Connection::serverName($systemName))->toBe($expected);
    })->with([
        'plain' => ['Stimmt', 'stimmt'],
        'spaces and capitals' => ['We Are Frank', 'we-are-frank'],
        'punctuation at the edges' => ['  Expo & Team!  ', 'expo-team'],
        'nothing usable' => ['***', 'craft'],
    ]);
});

describe('Connection::claudeCodeCommand()', function () {
    it('adds the server over HTTP under its name', function () {
        expect(Connection::claudeCodeCommand('stimmt', 'https://cms.example.com/ai/auth'))
            ->toBe('claude mcp add --transport http stimmt https://cms.example.com/ai/auth');
    });
});

describe('Connection::reachability()', function () {
    $url = 'https://cms.example.com/ai/auth';

    it('passes a 401 with a Bearer challenge: the client is asked to log in', function () use ($url) {
        expect(Connection::reachability(401, 'Bearer resource_metadata="x"', null, $url)->level)->toBe(Level::Ok);
    });

    // A 401 from basic auth or a proxy login is a wall, not Craft's challenge.
    it('fails a 401 without a Bearer challenge', function () use ($url) {
        expect(Connection::reachability(401, 'Basic realm="staging"', null, $url)->level)->toBe(Level::Error);
    });

    it('names a cache or proxy refusing POST, with the path to let through', function () use ($url) {
        $check = Connection::reachability(405, '', null, $url);

        expect($check->level)->toBe(Level::Error)
            ->and($check->message)->toContain('cache or proxy')
            ->and($check->fix)->toContain('POST requests on /ai/auth');
    });

    it('fails any other answer, with the status', function () use ($url) {
        $check = Connection::reachability(200, '', null, $url);

        expect($check->level)->toBe(Level::Error)
            ->and($check->message)->toContain('200');
    });

    // The server calling its own public address can be blocked where the
    // outside world gets through, so this cannot be called a failure.
    it('warns rather than fails when this server cannot reach itself', function () use ($url) {
        $check = Connection::reachability(null, '', 'Could not resolve host', $url);

        expect($check->level)->toBe(Level::Warning)
            ->and($check->message)->toContain('Could not resolve host');
    });
});

describe('Connection::probe()', function () {
    $client = static function (array $queue, array &$sent): Client {
        $stack = HandlerStack::create(new MockHandler($queue));
        $stack->push(Middleware::history($sent));

        return new Client(['handler' => $stack]);
    };

    it('opens with an unauthenticated MCP initialize POST, as a client does', function () use ($client) {
        $sent = [];
        Connection::probe($client([new Response(401, ['WWW-Authenticate' => 'Bearer realm="mcp"'])], $sent), 'https://cms.example.com/ai/auth');

        $request = $sent[0]['request'];
        expect($request->getMethod())->toBe('POST')
            ->and($request->hasHeader('Authorization'))->toBeFalse()
            ->and(json_decode((string) $request->getBody(), true)['method'])->toBe('initialize');
    });

    it('reads the status and challenge of the answer', function () use ($client) {
        $sent = [];

        expect(Connection::probe($client([new Response(401, ['WWW-Authenticate' => 'Bearer realm="mcp"'])], $sent), 'https://x.test/ai')->level)->toBe(Level::Ok)
            ->and(Connection::probe($client([new Response(405)], $sent), 'https://x.test/ai')->level)->toBe(Level::Error);
    });

    it('turns a network failure into a warning instead of throwing', function () use ($client) {
        $sent = [];
        $failure = new ConnectException('Connection refused', new Request('POST', 'https://x.test/ai'));

        expect(Connection::probe($client([$failure], $sent), 'https://x.test/ai')->level)->toBe(Level::Warning);
    });
});
