<?php

namespace Aropixel\PageBundle\DependencyInjection;

use Aropixel\PageBundle\Attribute\AsFixedPage;
use Aropixel\PageBundle\Component\Builder\BootstrapPageBuilderRenderer;
use Aropixel\PageBundle\Component\Builder\CustomBlockRendererInterface;
use Aropixel\PageBundle\Component\Builder\UiKitPageBuilderRenderer;
use Aropixel\PageBundle\Component\Builder\PageBuilderRendererInterface;
use Aropixel\PageBundle\Entity\PageInterface;
use Aropixel\PageBundle\Form\Type\DefaultPageType;
use Aropixel\PageBundle\Form\Type\DefaultTranslatablePageType;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Alias;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * @see http://symfony.com/doc/current/cookbook/bundles/extension.html
 */
class AropixelPageExtension extends Extension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = $this->getConfiguration($configs, $container);
        $config = $this->processConfiguration($configuration, $configs);

        $this->registerParameters($container, $config);

        $container->registerAttributeForAutoconfiguration(
            AsFixedPage::class,
            static function (ChildDefinition $definition, AsFixedPage $attribute): void {
                $definition->addTag('aropixel_page.fixed_page', [
                    'code'      => $attribute->code,
                    'title'     => $attribute->title,
                    'type'      => $attribute->type,
                    'deletable' => $attribute->deletable,
                ]);
            }
        );

        $container->registerForAutoconfiguration(CustomBlockRendererInterface::class)
            ->addTag('aropixel_page.block_renderer');

        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        $rendererKey = $config['page_builder']['renderer'] ?? 'uikit';
        $concreteClass = $rendererKey === 'bootstrap'
            ? BootstrapPageBuilderRenderer::class
            : UiKitPageBuilderRenderer::class;
        $container->setAlias(PageBuilderRendererInterface::class, new Alias($concreteClass, true));
    }

    /**
     * @param array<array<mixed>> $config
     */
    private function registerParameters(ContainerBuilder $container, array $config): void
    {
        $container->setParameter('aropixel_page.entities', $config['entities']);
        $container->setParameter('aropixel_page.entities.page', $config['entities'][PageInterface::class]);
        $container->setParameter('aropixel_page.form.default', DefaultPageType::class);
        $container->setParameter('aropixel_page.form.default_translatable', DefaultTranslatablePageType::class);
        // Built-in types are hardcoded; RegisterPageFormTypesPass adds application types.
        $container->setParameter('aropixel_page.forms', [
            'default' => DefaultPageType::class,
            'default_translatable' => DefaultTranslatablePageType::class,
        ]);
        $locales = $container->hasParameter('aropixel_admin.locales')
            ? $container->getParameter('aropixel_admin.locales')
            : [];
        $container->setParameter('aropixel_page.page_builder', array_merge($config['page_builder'], ['locales' => $locales]));
        $container->setParameter('aropixel_page.page_builder.enabled', $config['page_builder']['enabled']);
        $container->setParameter('aropixel_page.page_builder.allowed_blocks', $config['page_builder']['allowed_blocks']);
        $container->setParameter('aropixel_page.page_builder.required_blocks', $config['page_builder']['required_blocks']);
        $container->setParameter('aropixel_page.page_builder.max_sections', $config['page_builder']['max_sections']);
        $container->setParameter('aropixel_page.page_builder.section_colors', $config['page_builder']['section_colors']);
        $container->setParameter('aropixel_page.page_builder.custom_blocks', $config['page_builder']['custom_blocks']);
        $frontRoute = $config['page_builder']['front_route'];
        $container->setParameter('aropixel_page.page_builder.front_route', $frontRoute);
        $container->setParameter('aropixel_page.page_builder.front_route.name', $frontRoute['name']);
        $container->setParameter('aropixel_page.page_builder.front_route.parameter', $frontRoute['parameter']);
        $container->setParameter('aropixel_page.page_builder.front_route.include_parent', $frontRoute['include_parent']);
    }

    public function prepend(ContainerBuilder $container): void
    {
        $bundles = $container->getParameter('kernel.bundles');

        $config = array_merge(...$container->getExtensionConfig('doctrine'));

        // Automatically register the bundle's entities as PHP attributes.
        // This avoids having to manually configure the mapping in doctrine.yaml.
        if (!empty($config['dbal']) && !empty($config['orm'])) {
            $container->prependExtensionConfig('doctrine', ['orm' => ['mappings' => ['AropixelPageBundle' => ['is_bundle' => true, 'type' => 'attribute']]]]);
        }

        if (isset($bundles['FrameworkBundle'])) {
            $container->prependExtensionConfig('framework', [
                'asset_mapper' => [
                    'paths' => [
                        __DIR__ . '/../../assets' => '@aropixel/page-bundle',
                    ],
                ],
            ]);
        }

        if (isset($bundles['StimulusBundle'])) {
            // Any value given to controller_paths replaces StimulusBundle's default
            // (assets/controllers): list the application's folder again, or its
            // controllers are no longer registered.
            $controllerPaths = [__DIR__ . '/../../assets'];
            if (is_dir($container->getParameter('kernel.project_dir') . '/assets/controllers')) {
                array_unshift($controllerPaths, '%kernel.project_dir%/assets/controllers');
            }

            $container->prependExtensionConfig('stimulus', [
                'controller_paths' => $controllerPaths,
            ]);
        }

        if (isset($bundles['LiipImagineBundle'])) {
            $container->prependExtensionConfig('liip_imagine', [
                'filter_sets' => [
                    'page' => [
                        'jpeg_quality' => 85,
                        'png_compression_level' => 8,
                        'filters' => [
                            'strip' => null,
                            'relative_resize' => ['widen' => 800],
                        ],
                    ],
                ],
            ]);
        }
    }
}
