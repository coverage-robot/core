<?php

declare(strict_types=1);

namespace Packages\Configuration;

use Override;
use Packages\Contracts\Environment\Service;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class ConfigurationBundle extends AbstractBundle
{
    #[Override]
    public function loadExtension(
        array $config,
        ContainerConfigurator $configurator,
        ContainerBuilder $container
    ): void {
        $configurator->import(__DIR__ . '/../config/services.yaml');

        $this->populateContainerWithConfiguration($configurator, $config);
    }


    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        /**
         * @psalm-suppress UndefinedMethod
         * @psalm-suppress MixedMethodCall
         * @psalm-suppress InvalidTemplateParam
         */
        $definition->rootNode()
            ->children()
                ->enumNode('service')
                    ->values(Service::cases())
                ->end()
            ->end()
        ;
    }

    /**
     * Extract any configuration values from the configuration and populate the container with them.
     *
     * @param array<array-key, mixed> $config
     */
    private function populateContainerWithConfiguration(ContainerConfigurator $configurator, array $config): void
    {
        $configurator->parameters()->set('configuration.service', $config['service']);
    }
}
