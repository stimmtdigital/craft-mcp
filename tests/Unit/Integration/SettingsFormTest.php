<?php

declare(strict_types=1);

use stimmt\craft\Mcp\capabilities\RetourTools;
use stimmt\craft\Mcp\capabilities\TinkerTools;
use stimmt\craft\Mcp\integration\Capabilities;
use stimmt\craft\Mcp\integration\SettingsForm;

describe('SettingsForm::overrides()', function () {
    // The config file wins over the control panel, as Craft's own config
    // files do, so the screen must not pretend a change there will apply.
    it('locks every setting the config file sets for this environment', function () {
        expect(array_keys(SettingsForm::overrides(['entryWriteMode', 'disabledTools'], false)))
            ->toBe(['entryWriteMode', 'disabledTools']);
    });

    it('locks the dangerous tools in production unless the config file sets them', function () {
        expect(SettingsForm::overrides([], true))->toHaveKey('enableDangerousTools')
            ->and(SettingsForm::overrides([], true)['enableDangerousTools'])->toContain('Off in production')
            ->and(SettingsForm::overrides(['enableDangerousTools'], true)['enableDangerousTools'])->toContain('config/craft-mcp.php')
            ->and(SettingsForm::overrides([], false))->toBe([]);
    });
});

describe('SettingsForm::toolOptions()', function () {
    it('lists every tool name once, sorted, as checkbox options', function () {
        $options = SettingsForm::toolOptions([TinkerTools::class, RetourTools::class, TinkerTools::class]);

        expect($options)->toBe([
            ['label' => 'stimmt_redirects_404s', 'value' => 'stimmt_redirects_404s'],
            ['label' => 'stimmt_tinker', 'value' => 'stimmt_tinker'],
        ]);
    });

    // A plugin installed later must be disable-able before its tools appear.
    it('includes the tools of optional plugins that are not installed', function () {
        $names = array_column(SettingsForm::toolOptions(Capabilities::all()), 'value');

        expect($names)->toContain('stimmt_seo_gaps')
            ->and($names)->toContain('stimmt_commerce_orders_list')
            ->and($names)->toContain('stimmt_health');
    });
});
