<?php

declare(strict_types=1);

/*
 * This file is part of the Typescript Types bundle.
 *
 * (c) Loïc Sapone <loic@sapone.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use IQ2i\TypescriptTypesBundle\Command\SyncTypesCommand;
use IQ2i\TypescriptTypesBundle\TypeScript\Downloader;
use IQ2i\TypescriptTypesBundle\TypeScript\Resolver;
use IQ2i\TypescriptTypesBundle\TypeScript\TsConfigManager;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('iq2i_typescript_types.resolver', Resolver::class)
        ->args([service(HttpClientInterface::class)]);

    $services->set('iq2i_typescript_types.downloader', Downloader::class)
        ->args([service(HttpClientInterface::class)]);

    $services->set('iq2i_typescript_types.tsconfig_manager', TsConfigManager::class)
        ->args([param('kernel.project_dir')]);

    $services->set('iq2i_typescript_types.command.sync_types', SyncTypesCommand::class)
        ->args([
            service('iq2i_typescript_types.resolver'),
            service('iq2i_typescript_types.downloader'),
            service('iq2i_typescript_types.tsconfig_manager'),
            param('kernel.project_dir'),
        ])
        ->tag('console.command');
};
