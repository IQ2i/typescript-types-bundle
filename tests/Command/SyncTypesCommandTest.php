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

namespace IQ2i\TypescriptTypesBundle\Tests\Command;

use IQ2i\TypescriptTypesBundle\Command\SyncTypesCommand;
use IQ2i\TypescriptTypesBundle\TypeScript\Downloader;
use IQ2i\TypescriptTypesBundle\TypeScript\Resolver;
use IQ2i\TypescriptTypesBundle\TypeScript\TsConfigManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class SyncTypesCommandTest extends TestCase
{
    private Resolver&MockObject $resolver;
    private Downloader&MockObject $downloader;
    private SyncTypesCommand $command;
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir().'/sync_types_test_'.uniqid();
        mkdir($this->tmpDir, 0777, true);

        $this->resolver = $this->createMock(Resolver::class);
        $this->downloader = $this->createMock(Downloader::class);
        $this->command = new SyncTypesCommand($this->resolver, $this->downloader, new TsConfigManager($this->tmpDir), $this->tmpDir);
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

    private function writeImportmap(array $importmap): void
    {
        $export = var_export($importmap, true);
        file_put_contents(
            $this->tmpDir.'/importmap.php',
            "<?php\n\nreturn $export;\n"
        );
    }

    public function testCommandFailsWhenImportmapIsMissing(): void
    {
        $this->resolver->expects($this->never())->method('resolve');

        $commandTester = new CommandTester($this->command);
        $commandTester->execute([]);

        $this->assertSame(Command::FAILURE, $commandTester->getStatusCode());
        $this->assertStringContainsString('importmap.php not found.', $commandTester->getDisplay());
    }

    public function testCommandSucceedsWithNoNpmPackages(): void
    {
        $this->writeImportmap([
            'app' => ['path' => './assets/app.js', 'entrypoint' => true],
        ]);

        $this->resolver->expects($this->never())->method('resolve');

        $commandTester = new CommandTester($this->command);
        $commandTester->execute([]);

        $commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('Types synced successfully.', $commandTester->getDisplay());
    }

    public function testCommandDownloadsTypesForScopedPackage(): void
    {
        $this->writeImportmap([
            '@hotwired/stimulus' => ['version' => '3.2.2'],
        ]);

        $this->resolver->expects($this->once())
            ->method('resolve')
            ->with('@hotwired/stimulus', '3.2.2')
            ->willReturn(['https://cdn.jsdelivr.net/npm/@hotwired/stimulus@3.2.2/index.d.ts']);

        $this->downloader->expects($this->once())
            ->method('download')
            ->with(
                ['https://cdn.jsdelivr.net/npm/@hotwired/stimulus@3.2.2/index.d.ts'],
                $this->tmpDir.'/assets/vendor/@types/@hotwired/stimulus'
            );

        $commandTester = new CommandTester($this->command);
        $commandTester->execute([]);

        $commandTester->assertCommandIsSuccessful();
    }

    public function testCommandSkipsPackagesWithNoTypesFound(): void
    {
        $this->writeImportmap([
            'some-package' => ['version' => '1.0.0'],
        ]);

        $this->resolver->method('resolve')->willReturn([]);
        $this->downloader->expects($this->never())->method('download');

        $commandTester = new CommandTester($this->command);
        $commandTester->execute([]);

        $commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('No types found for some-package, skipping.', $commandTester->getDisplay());
        $this->assertStringContainsString('Types synced successfully.', $commandTester->getDisplay());
    }

    public function testCommandHandlesMultiplePackages(): void
    {
        $this->writeImportmap([
            'app' => ['path' => './assets/app.js', 'entrypoint' => true],
            '@hotwired/stimulus' => ['version' => '3.2.2'],
            'stimulus-use' => ['version' => '0.52.2'],
        ]);

        $this->resolver->expects($this->exactly(2))
            ->method('resolve')
            ->willReturn(['https://cdn.jsdelivr.net/npm/dummy@1.0.0/index.d.ts']);

        $this->downloader->expects($this->exactly(2))->method('download');

        $commandTester = new CommandTester($this->command);
        $commandTester->execute([]);

        $commandTester->assertCommandIsSuccessful();
    }

    public function testCommandCreatesTsConfigWhenMissing(): void
    {
        $this->writeImportmap([
            '@hotwired/stimulus' => ['version' => '3.2.2'],
        ]);

        $this->resolver->method('resolve')->willReturn([
            'https://cdn.jsdelivr.net/npm/@hotwired/stimulus@3.2.2/index.d.ts',
        ]);
        $this->downloader->method('download');

        $commandTester = new CommandTester($this->command);
        $commandTester->execute([]);

        $commandTester->assertCommandIsSuccessful();

        $tsconfigPath = $this->tmpDir.'/tsconfig.json';
        $this->assertFileExists($tsconfigPath);

        $data = json_decode((string) file_get_contents($tsconfigPath), true);
        $this->assertSame(['./assets/vendor/@types/@hotwired/stimulus'], $data['compilerOptions']['paths']['@hotwired/stimulus']);
        $this->assertStringContainsString('tsconfig.json created', $commandTester->getDisplay());
    }

    public function testCommandDoesNotModifyCorrectTsConfig(): void
    {
        $original = json_encode(
            ['compilerOptions' => ['paths' => ['@hotwired/stimulus' => ['./assets/vendor/@types/@hotwired/stimulus']]]],
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES
        )."\n";
        file_put_contents($this->tmpDir.'/tsconfig.json', $original);

        $this->writeImportmap([
            '@hotwired/stimulus' => ['version' => '3.2.2'],
        ]);

        $this->resolver->method('resolve')->willReturn([
            'https://cdn.jsdelivr.net/npm/@hotwired/stimulus@3.2.2/index.d.ts',
        ]);
        $this->downloader->method('download');

        $commandTester = new CommandTester($this->command);
        $commandTester->execute([]);

        $commandTester->assertCommandIsSuccessful();

        $this->assertSame($original, file_get_contents($this->tmpDir.'/tsconfig.json'));
        $this->assertStringNotContainsString('tsconfig.json', $commandTester->getDisplay());
    }
}
