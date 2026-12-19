<?php

declare(strict_types=1);

namespace App\Tests\Service\Templating;

use App\Extension\CoverageTemplateExtension;
use App\Service\Templating\CoverageTemplateSandboxFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class CoverageTemplateSandboxFactoryTest extends KernelTestCase
{
    public function testEnvironmentLoadsCorrectDirectoryOfTemplates(): void
    {
        /** @var Environment $environment */
        $environment = $this->getContainer()
            ->get(CoverageTemplateSandboxFactory::class)
            ->createEnvironment();

        $loader = $environment->getLoader();

        $this->assertInstanceOf(FilesystemLoader::class, $loader);

        $paths = $loader->getPaths();

        $this->assertSame(['templates/coverage'], $paths);
    }

    public function testEnvironmentHasCoverageExtension(): void
    {
        /** @var Environment $environment */
        $environment = $this->getContainer()
            ->get(CoverageTemplateSandboxFactory::class)
            ->createEnvironment();

        $coverageTemplateExtension = $environment->getExtension(CoverageTemplateExtension::class);

        $this->assertInstanceOf(CoverageTemplateExtension::class, $coverageTemplateExtension);
    }
}
