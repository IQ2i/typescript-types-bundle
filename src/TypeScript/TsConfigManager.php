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

namespace IQ2i\TypescriptTypesBundle\TypeScript;

use Symfony\Component\Console\Output\OutputInterface;

class TsConfigManager
{
    public function __construct(
        private readonly string $projectDir,
    ) {
    }

    /**
     * @param string[] $packages
     */
    public function update(OutputInterface $output, array $packages): void
    {
        if ([] === $packages) {
            return;
        }

        $path = $this->projectDir.'/tsconfig.json';

        $newPaths = [];
        foreach ($packages as $package) {
            $newPaths[$package] = ['./assets/vendor/@types/'.$package];
        }

        if (!file_exists($path)) {
            $content = json_encode(
                ['compilerOptions' => ['paths' => $newPaths]],
                \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES
            )."\n";
            file_put_contents($path, $content);
            $output->writeln('<info>tsconfig.json created with paths configuration.</info>');

            return;
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (null === $data) {
            $output->writeln('<comment>Warning: tsconfig.json is not valid JSON, skipping update.</comment>');

            return;
        }

        $modified = false;
        foreach ($newPaths as $package => $paths) {
            if (!isset($data['compilerOptions']['paths'][$package]) || !\in_array($paths[0], $data['compilerOptions']['paths'][$package], true)) {
                $data['compilerOptions']['paths'][$package] = $paths;
                $modified = true;
            }
        }

        if (!$modified) {
            return;
        }

        $content = json_encode($data, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES)."\n";
        file_put_contents($path, $content);
        $output->writeln('<info>tsconfig.json updated with paths configuration.</info>');
    }
}
