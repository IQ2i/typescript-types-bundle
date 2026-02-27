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

namespace IQ2i\TypescriptTypesBundle\Tests;

use IQ2i\TypescriptTypesBundle\Command\SyncTypesCommand;
use IQ2i\TypescriptTypesBundle\Tests\App\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class BundleIntegrationTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testServicesAreRegistered(): void
    {
        $container = self::getContainer();

        $this->assertTrue($container->has('iq2i_typescript_types.resolver'));
        $this->assertTrue($container->has('iq2i_typescript_types.downloader'));
        $this->assertTrue($container->has('iq2i_typescript_types.tsconfig_manager'));
        $this->assertTrue($container->has('iq2i_typescript_types.command.sync_types'));
    }

    public function testSyncTypesCommandIsWiredWithProjectDir(): void
    {
        $container = self::getContainer();

        $command = $container->get('iq2i_typescript_types.command.sync_types');

        $this->assertInstanceOf(SyncTypesCommand::class, $command);
    }
}
