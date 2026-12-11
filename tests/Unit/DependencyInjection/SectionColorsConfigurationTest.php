<?php

namespace Aropixel\PageBundle\Tests\Unit\DependencyInjection;

use Aropixel\PageBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;

/**
 * `page_builder.section_colors[].default` tells the inspector which colour the site applies when the
 * author chooses none. Optional: an application that declares none keeps the inherited colour.
 */
final class SectionColorsConfigurationTest extends TestCase
{
    public function testTheDefaultsDeclareNoSiteColour(): void
    {
        $colors = $this->process([])['page_builder']['section_colors'];

        self::assertSame(['text', 'title', 'link'], array_column($colors, 'key'));
    }

    public function testAColourMayDeclareWhatTheSiteApplies(): void
    {
        $colors = $this->process(['page_builder' => ['section_colors' => [
            ['key' => 'link', 'label' => 'Liens', 'variable' => '--pb-link-color', 'default' => 'var(--brand-link)'],
            ['key' => 'text', 'label' => 'Texte', 'variable' => '--pb-text-color', 'inherited' => true],
        ]]])['page_builder']['section_colors'];

        self::assertSame('var(--brand-link)', $colors[0]['default']);
        self::assertNull($colors[1]['default']);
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
