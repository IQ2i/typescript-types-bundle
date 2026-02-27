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

namespace IQ2i\TypescriptTypesBundle\Tests\TypeScript;

use IQ2i\TypescriptTypesBundle\TypeScript\TsConfigManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;

class TsConfigManagerTest extends TestCase
{
    private string $tmpDir;
    private TsConfigManager $manager;
    private BufferedOutput $output;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir().'/tsconfig_manager_test_'.uniqid();
        mkdir($this->tmpDir, 0777, true);

        $this->manager = new TsConfigManager($this->tmpDir);
        $this->output = new BufferedOutput();
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tmpDir);
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) as $item) {
            if ('.' === $item || '..' === $item) {
                continue;
            }

            $path = $dir.'/'.$item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }

    public function testUpdateDoesNothingWhenPackagesIsEmpty(): void
    {
        $this->manager->update($this->output, []);

        $this->assertFileDoesNotExist($this->tmpDir.'/tsconfig.json');
        $this->assertSame('', $this->output->fetch());
    }

    public function testUpdateCreatesTsConfigWhenMissing(): void
    {
        $this->manager->update($this->output, ['mypackage']);

        $tsconfigPath = $this->tmpDir.'/tsconfig.json';
        $this->assertFileExists($tsconfigPath);

        $data = json_decode((string) file_get_contents($tsconfigPath), true);
        $this->assertSame(['./assets/vendor/@types/mypackage'], $data['compilerOptions']['paths']['mypackage']);
        $this->assertStringContainsString('tsconfig.json created', $this->output->fetch());
    }

    public function testUpdateCreatesTsConfigForScopedPackage(): void
    {
        $this->manager->update($this->output, ['@hotwired/stimulus']);

        $data = json_decode((string) file_get_contents($this->tmpDir.'/tsconfig.json'), true);
        $this->assertSame(
            ['./assets/vendor/@types/@hotwired/stimulus'],
            $data['compilerOptions']['paths']['@hotwired/stimulus']
        );
    }

    public function testUpdateCreatesTsConfigWithMultiplePackages(): void
    {
        $this->manager->update($this->output, ['@hotwired/stimulus', 'stimulus-use']);

        $data = json_decode((string) file_get_contents($this->tmpDir.'/tsconfig.json'), true);
        $this->assertSame(
            ['./assets/vendor/@types/@hotwired/stimulus'],
            $data['compilerOptions']['paths']['@hotwired/stimulus']
        );
        $this->assertSame(
            ['./assets/vendor/@types/stimulus-use'],
            $data['compilerOptions']['paths']['stimulus-use']
        );
    }

    public function testUpdateWarnsWhenTsConfigIsInvalidJson(): void
    {
        file_put_contents($this->tmpDir.'/tsconfig.json', 'not valid json');

        $this->manager->update($this->output, ['mypackage']);

        $this->assertStringContainsString('Warning', $this->output->fetch());
    }

    public function testUpdateDoesNotModifyWhenPathsAreAlreadyCorrect(): void
    {
        $original = json_encode(
            ['compilerOptions' => ['paths' => ['mypackage' => ['./assets/vendor/@types/mypackage']]]],
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES
        )."\n";
        file_put_contents($this->tmpDir.'/tsconfig.json', $original);

        $this->manager->update($this->output, ['mypackage']);

        $this->assertSame($original, file_get_contents($this->tmpDir.'/tsconfig.json'));
        $this->assertSame('', $this->output->fetch());
    }

    public function testUpdateAddsMissingPackagePath(): void
    {
        $initial = json_encode(
            ['compilerOptions' => ['paths' => ['other' => ['./assets/vendor/@types/other']]]],
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES
        )."\n";
        file_put_contents($this->tmpDir.'/tsconfig.json', $initial);

        $this->manager->update($this->output, ['mypackage']);

        $data = json_decode((string) file_get_contents($this->tmpDir.'/tsconfig.json'), true);
        $this->assertSame(['./assets/vendor/@types/mypackage'], $data['compilerOptions']['paths']['mypackage']);
        $this->assertSame(['./assets/vendor/@types/other'], $data['compilerOptions']['paths']['other']);
        $this->assertStringContainsString('tsconfig.json updated', $this->output->fetch());
    }

    public function testUpdateAddsPathWhenCompilerOptionsHasNoPathsKey(): void
    {
        $initial = json_encode(['compilerOptions' => []], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES)."\n";
        file_put_contents($this->tmpDir.'/tsconfig.json', $initial);

        $this->manager->update($this->output, ['mypackage']);

        $data = json_decode((string) file_get_contents($this->tmpDir.'/tsconfig.json'), true);
        $this->assertSame(['./assets/vendor/@types/mypackage'], $data['compilerOptions']['paths']['mypackage']);
        $this->assertStringContainsString('tsconfig.json updated', $this->output->fetch());
    }
}
