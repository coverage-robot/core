<?php

use Rector\Config\RectorConfig;
use Rector\Php83\Rector\ClassMethod\AddOverrideAttributeToOverriddenMethodsRector;
use Rector\Php85\Rector\Property\AddOverrideAttributeToOverriddenPropertiesRector;

return RectorConfig::configure()
    ->withPreparedSets(
        deadCode: true,
        codingStyle: true,
        typeDeclarations: true,
        typeDeclarationDocblocks: true,
        privatization: true,
        instanceOf: true,
        earlyReturn: true,
        carbon: false, // No services use Carbon
        rectorPreset: true,
        phpunitCodeQuality: true,
        doctrineCodeQuality: false, // No service use Doctrine
        symfonyCodeQuality: true,
        symfonyConfigs: true
    )
    ->withComposerBased(
        twig: true,
        doctrine: false, // No service use Doctrine
        phpunit: true,
        symfony: true,
        netteUtils: false, // No service use Nette
        laravel: false // No service use Laravel
    )
    ->withImportNames(
        importNames: true,
        importDocBlockNames: true,
        importShortClasses: true,
        removeUnusedImports: true,
    )
    ->withPhpSets()
    ->withAttributesSets()
    ->withTreatClassesAsFinal()
    /**
     * Make sure all overridden methods have the `#[Override]` attribute.
     */
    ->withConfiguredRule(AddOverrideAttributeToOverriddenMethodsRector::class, [
        'allow_override_empty_method' => true
    ]);
