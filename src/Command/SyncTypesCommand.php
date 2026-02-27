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

namespace IQ2i\TypescriptTypesBundle\Command;

use IQ2i\TypescriptTypesBundle\TypeScript\Downloader;
use IQ2i\TypescriptTypesBundle\TypeScript\Resolver;
use IQ2i\TypescriptTypesBundle\TypeScript\TsConfigManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'typescript:types:download', description: 'Download TypeScript types for all packages declared in importmap.php.')]
class SyncTypesCommand extends Command
{
    public function __construct(
        private readonly Resolver $resolver,
        private readonly Downloader $downloader,
        private readonly TsConfigManager $tsConfigManager,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $importmapPath = $this->projectDir.'/importmap.php';

        if (!file_exists($importmapPath)) {
            $output->writeln('<error>importmap.php not found.</error>');

            return Command::FAILURE;
        }

        $importmap = require $importmapPath;

        $downloadedPackages = [];

        foreach ($importmap as $package => $config) {
            if (!isset($config['version'])) {
                continue;
            }

            $version = $config['version'];

            $output->writeln("Resolving $package...");

            $files = $this->resolver->resolve($package, $version);

            if (!$files) {
                $output->writeln("<comment>No types found for $package, skipping.</comment>");
                continue;
            }

            $this->downloader->download($files, $this->projectDir.'/assets/vendor/@types/'.$package);
            $downloadedPackages[] = $package;
        }

        $this->tsConfigManager->update($output, $downloadedPackages);

        $output->writeln('<info>Types synced successfully.</info>');

        return Command::SUCCESS;
    }
}
