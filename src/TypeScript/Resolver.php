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

class Resolver
{
    public function __construct(
        private HttpClientInterface $client,
    ) {
    }

    public function resolve(string $package, string $version = 'latest'): array
    {
        $packageJson = $this->fetchJson(
            "https://cdn.jsdelivr.net/npm/$package@$version/package.json"
        );

        if (!$packageJson) {
            return [];
        }

        $types =
            $packageJson['types']
            ?? $packageJson['typings']
            ?? null;

        if (!$types) {
            $package = $this->toTypesPackage($package);

            return $this->resolve($package, $version);
        }

        $flat = $this->fetchJson(
            "https://data.jsdelivr.com/v1/package/npm/$package@$version/flat"
        );

        if (!$flat) {
            return [];
        }

        $files = [
            "https://cdn.jsdelivr.net/npm/$package@$version/package.json",
        ];

        foreach ($flat['files'] as $file) {
            if (str_ends_with($file['name'], '.d.ts')) {
                $files[] =
                    "https://cdn.jsdelivr.net/npm/$package@$version"
                    .$file['name'];
            }
        }

        return $files;
    }

    private function fetchJson(string $url): ?array
    {
        $response = $this->client->request('GET', $url);

        if (200 !== $response->getStatusCode()) {
            return null;
        }

        return $response->toArray();
    }

    private function toTypesPackage(string $package): string
    {
        if (str_starts_with($package, '@')) {
            [$scope, $name] = explode('/', $package);

            return '@types/'.substr($scope, 1).'__'.$name;
        }

        return '@types/'.$package;
    }
}
