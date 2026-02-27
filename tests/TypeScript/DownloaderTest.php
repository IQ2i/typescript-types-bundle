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

use IQ2i\TypescriptTypesBundle\TypeScript\Downloader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class DownloaderTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir().'/downloader_test_'.uniqid();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpDir)) {
            $this->removeDirectory($this->tmpDir);
        }
    }

    public function testDownloadCreatesTargetDirectoryIfMissing(): void
    {
        $downloader = new Downloader(new MockHttpClient([
            new MockResponse('// type definitions'),
        ]));

        $downloader->download(
            ['https://cdn.jsdelivr.net/npm/mypackage@1.0.0/index.d.ts'],
            $this->tmpDir
        );

        $this->assertDirectoryExists($this->tmpDir);
    }

    public function testDownloadWritesFileAtCorrectPath(): void
    {
        $content = '// type definitions';
        $downloader = new Downloader(new MockHttpClient([
            new MockResponse($content),
        ]));

        $downloader->download(
            ['https://cdn.jsdelivr.net/npm/mypackage@1.0.0/index.d.ts'],
            $this->tmpDir
        );

        $this->assertFileExists($this->tmpDir.'/index.d.ts');
        $this->assertStringEqualsFile($this->tmpDir.'/index.d.ts', $content);
    }

    public function testDownloadPreservesSubdirectoryStructure(): void
    {
        $downloader = new Downloader(new MockHttpClient([
            new MockResponse('// type definitions'),
            new MockResponse('// type definitions'),
        ]));

        $downloader->download(
            [
                'https://cdn.jsdelivr.net/npm/mypackage@1.0.0/types/index.d.ts',
                'https://cdn.jsdelivr.net/npm/mypackage@1.0.0/types/foo/bar.d.ts',
            ],
            $this->tmpDir
        );

        $this->assertFileExists($this->tmpDir.'/types/index.d.ts');
        $this->assertFileExists($this->tmpDir.'/types/foo/bar.d.ts');
    }

    private function removeDirectory(string $dir): void
    {
        $files = glob($dir.'/*', \GLOB_MARK) ?: [];
        foreach ($files as $file) {
            if (str_ends_with($file, '/')) {
                $this->removeDirectory(rtrim($file, '/'));
            } else {
                unlink($file);
            }
        }
        rmdir($dir);
    }
}
