<?php

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPreparedSets(
        deadCode: true,
        codingStyle: true,
        codeQuality: true,
        typeDeclarations: true,
        typeDeclarationDocblocks: true,
        privatization: true,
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
    ->withTreatClassesAsFinal();
