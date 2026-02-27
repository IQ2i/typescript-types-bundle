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

use Symfony\Contracts\HttpClient\HttpClientInterface;

class Downloader
{
    public function __construct(
        private HttpClientInterface $client,
    ) {
    }

    public function download(array $urls, string $targetDir): void
    {
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0o777, true);
        }

        $responses = [];
        foreach ($urls as $url) {
            $responses[] = $this->client->request('GET', $url, ['user_data' => $url]);
        }

        foreach ($this->client->stream($responses) as $response => $chunk) {
            if (!$chunk->isLast()) {
                continue;
            }

            $url = $response->getInfo('user_data');
            $relativePath = $this->extractRelativePath($url);
            $filePath = $targetDir.$relativePath;
            $fileDir = \dirname($filePath);

            if (!is_dir($fileDir)) {
                mkdir($fileDir, 0o777, true);
            }

            file_put_contents($filePath, $response->getContent());
        }
    }

    private function extractRelativePath(string $url): string
    {
        if (preg_match('#/npm/(?:@[^/]+/)?[^@/]+@[^/]+(/.*)?#', $url, $matches)) {
            return $matches[1] ?? '/'.basename($url);
        }

        return '/'.basename($url);
    }
}
