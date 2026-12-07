<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class PluginFilesTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testComposerJsonMatchesMarketplaceRules(): void
    {
        $composer = json_decode((string) file_get_contents($this->root.'/composer.json'), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('mautic-plugin', $composer['type']);
        self::assertSame('MauticBulkoBundle', $composer['extra']['install-directory-name']);
        self::assertArrayHasKey('php', $composer['require']);
        self::assertSame('MauticPlugin\\MauticBulkoBundle\\', array_key_first($composer['autoload']['psr-4']));
    }

    public function testBundleConfigAndIcon(): void
    {
        $config = require $this->root.'/Config/config.php';

        self::assertSame('Bulko SMTP', $config['name']);
        self::assertFileExists($this->root.'/Assets/img/bulko.png');
        self::assertFileExists($this->root.'/MauticBulkoBundle.php');
    }
}
