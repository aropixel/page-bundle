<?php

namespace Aropixel\PageBundle\Tests\Unit\DependencyInjection;

use Aropixel\PageBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

/**
 * `page_builder.hidden_settings` hides inspector settings an application does not need. The keys
 * are a closed list: a typo must fail the container build, not silently hide nothing.
 */
final class HiddenSettingsConfigurationTest extends TestCase
{
    public function testNothingIsHiddenByDefault(): void
    {
        self::assertSame([], $this->process([])['page_builder']['hidden_settings']);
    }

    public function testKnownSettingsAreAccepted(): void
    {
        $hidden = ['column.height', 'column.background.image', 'row.slider'];

        self::assertSame($hidden, $this->process(['page_builder' => ['hidden_settings' => $hidden]])['page_builder']['hidden_settings']);
    }

    public function testAnUnknownSettingIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process(['page_builder' => ['hidden_settings' => ['column.heigth']]]);
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function process(array $config): array
    {
        return (new Processor())->processConfiguration(new Configuration(), [$config]);
    }
}
