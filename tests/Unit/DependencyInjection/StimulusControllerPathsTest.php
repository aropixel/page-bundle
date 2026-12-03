<?php

namespace Aropixel\PageBundle\Tests\Unit\DependencyInjection;

use Aropixel\PageBundle\DependencyInjection\AropixelPageExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\UX\StimulusBundle\DependencyInjection\StimulusExtension;

/**
 * The bundle adds its own folder to stimulus.controller_paths. Any value given to that
 * option replaces StimulusBundle's default, so the application's assets/controllers
 * must be listed again or its controllers silently stop being registered.
 */
class StimulusControllerPathsTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        if (!class_exists(StimulusExtension::class)) {
            self::markTestSkipped('symfony/stimulus-bundle is not installed.');
        }

        $this->projectDir = sys_get_temp_dir() . '/' . uniqid('aropixel_stimulus_', true);
        (new Filesystem())->mkdir($this->projectDir);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->projectDir);
    }

    public function testKeepsTheApplicationControllersFolder(): void
    {
        (new Filesystem())->mkdir($this->projectDir . '/assets/controllers');

        $paths = $this->resolvedControllerPaths();

        self::assertContains($this->projectDir . '/assets/controllers', $paths);
        self::assertContains(realpath(__DIR__ . '/../../../assets'), array_map('realpath', $paths));
    }

    public function testDoesNotAddAMissingApplicationFolder(): void
    {
        $paths = $this->resolvedControllerPaths();

        self::assertSame([realpath(__DIR__ . '/../../../assets')], array_map('realpath', $paths));
    }

    /**
     * @return list<string>
     */
    private function resolvedControllerPaths(): array
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.project_dir', $this->projectDir);
        $container->setParameter('kernel.bundles', ['StimulusBundle' => \Symfony\UX\StimulusBundle\StimulusBundle::class]);

        (new AropixelPageExtension())->prepend($container);

        $stimulus = new StimulusExtension();
        $config = (new Processor())->processConfiguration($stimulus, $container->getExtensionConfig('stimulus'));

        return $container->getParameterBag()->resolveValue($config['controller_paths']);
    }
}
