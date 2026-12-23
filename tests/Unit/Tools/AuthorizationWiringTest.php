<?php

declare(strict_types=1);

use stimmt\craft\Mcp\capabilities\EntryTools;
use stimmt\craft\Mcp\capabilities\EntryWorkflowTools;
use stimmt\craft\Mcp\capabilities\NestedEntryTools;
use stimmt\craft\Mcp\capabilities\RetourTools;
use stimmt\craft\Mcp\support\Authorization;

// Every tool that writes or reveals a single element must consult the
// acting-user guard first, so a connection inherits the linked user's real
// control panel permissions (issue #34). Craft's own scopes only say whether
// a client may write at all, not which entries. Method => the assertion its
// body must contain.
it('guards every element tool with the acting-user authorization', function (string $class, string $method, string $assertion) {
    $reflection = new ReflectionMethod($class, $method);
    $file = (string) file_get_contents((string) $reflection->getFileName());
    $lines = array_slice(
        explode("\n", $file),
        $reflection->getStartLine() - 1,
        $reflection->getEndLine() - $reflection->getStartLine() + 1,
    );

    expect(implode("\n", $lines))->toContain("Authorization::{$assertion}(");
})->with([
    [EntryTools::class, 'countEntries', 'scopeQuery'],
    [EntryTools::class, 'resolveRef', 'assertCanView'],
    [EntryTools::class, 'previewUrl', 'assertCanView'],
    [EntryWorkflowTools::class, 'publishEntry', 'assertCanPublish'],
    [EntryWorkflowTools::class, 'copyEntryToSite', 'assertCanSave'],
    // It reads the source site's values, so it must be allowed to view them.
    [EntryWorkflowTools::class, 'copyEntryToSite', 'assertCanView'],
    // Retour's 404 statistics are behind Retour's own dashboard permission.
    [RetourTools::class, 'notFound', 'assertCan'],
    // The canonical-id publish path applies drafts[0]; the guard must check
    // that draft object itself (peer-draft permissions), not only the canonical.
    [EntryWorkflowTools::class, 'publishCanonical', 'assertCanPublish'],
    [NestedEntryTools::class, 'createNestedEntry', 'assertCanSave'],
    [NestedEntryTools::class, 'moveNestedEntry', 'assertCanSave'],
]);

// The owner of a nested block may be a draft, someone else's included.
// Checking only its canonical skips the peer-draft permissions, so both the
// owner as resolved and its canonical must be checked.
it('checks the owner draft itself, not only its canonical, before a nested block write', function (string $method) {
    $reflection = new ReflectionMethod(NestedEntryTools::class, $method);
    $lines = array_slice(
        explode("\n", (string) file_get_contents((string) $reflection->getFileName())),
        $reflection->getStartLine() - 1,
        $reflection->getEndLine() - $reflection->getStartLine() + 1,
    );
    $body = implode("\n", $lines);

    expect($body)->toContain('Authorization::assertCanSave($ownerEntry);')
        ->and($body)->toContain('Authorization::assertCanSave($ownerEntry->getCanonical());');
})->with(['createNestedEntry', 'moveNestedEntry']);

// Without viewPeerAssets a user may only see their own uploads. editable()
// is the condition Craft's asset index applies for it, as for entries.
it('limits asset lists to what the user may view, peer assets included', function () {
    $reflection = new ReflectionMethod(Authorization::class, 'scopeAssets');
    $lines = array_slice(
        explode("\n", (string) file_get_contents((string) $reflection->getFileName())),
        $reflection->getStartLine() - 1,
        $reflection->getEndLine() - $reflection->getStartLine() + 1,
    );

    expect(implode("\n", $lines))->toContain('$query->editable();');
});
