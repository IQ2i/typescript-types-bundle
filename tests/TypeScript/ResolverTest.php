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

use IQ2i\TypescriptTypesBundle\TypeScript\Resolver;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class ResolverTest extends TestCase
{
    private HttpClientInterface&MockObject $client;
    private Resolver $resolver;

    protected function setUp(): void
    {
        $this->client = $this->createMock(HttpClientInterface::class);
        $this->resolver = new Resolver($this->client);
    }

    public function testResolvePackageWithTypesField(): void
    {
        $packageJsonResponse = $this->createResponseMock(200, [
            'name' => 'mypackage',
            'types' => 'index.d.ts',
        ]);
        $flatResponse = $this->createResponseMock(200, [
            'files' => [
                ['name' => '/index.d.ts'],
                ['name' => '/index.js'],
                ['name' => '/index.d.ts.map'],
            ],
        ]);

        $this->client->method('request')->willReturnCallback(
            static function (string $method, string $url) use ($packageJsonResponse, $flatResponse): ResponseInterface {
                if (str_contains($url, 'package.json')) {
                    return $packageJsonResponse;
                }

                return $flatResponse;
            }
        );

        $result = $this->resolver->resolve('mypackage', '1.0.0');

        $this->assertSame([
            'https://cdn.jsdelivr.net/npm/mypackage@1.0.0/package.json',
            'https://cdn.jsdelivr.net/npm/mypackage@1.0.0/index.d.ts',
        ], $result);
    }

    public function testResolvePackageWithTypingsField(): void
    {
        $packageJsonResponse = $this->createResponseMock(200, [
            'name' => 'mypackage',
            'typings' => 'dist/index.d.ts',
        ]);
        $flatResponse = $this->createResponseMock(200, [
            'files' => [
                ['name' => '/dist/index.d.ts'],
                ['name' => '/dist/index.js'],
            ],
        ]);

        $this->client->method('request')->willReturnCallback(
            static function (string $method, string $url) use ($packageJsonResponse, $flatResponse): ResponseInterface {
                if (str_contains($url, 'package.json')) {
                    return $packageJsonResponse;
                }

                return $flatResponse;
            }
        );

        $result = $this->resolver->resolve('mypackage', '1.0.0');

        $this->assertSame([
            'https://cdn.jsdelivr.net/npm/mypackage@1.0.0/package.json',
            'https://cdn.jsdelivr.net/npm/mypackage@1.0.0/dist/index.d.ts',
        ], $result);
    }

    public function testResolvePackageWithFallbackToTypes(): void
    {
        $noTypesResponse = $this->createResponseMock(200, ['name' => 'mypackage']);
        $typesPackageJsonResponse = $this->createResponseMock(200, [
            'name' => '@types/mypackage',
            'types' => 'index.d.ts',
        ]);
        $flatResponse = $this->createResponseMock(200, [
            'files' => [
                ['name' => '/index.d.ts'],
            ],
        ]);

        $this->client->method('request')->willReturnCallback(
            static function (string $method, string $url) use ($noTypesResponse, $typesPackageJsonResponse, $flatResponse): ResponseInterface {
                if (str_contains($url, '@types/mypackage')) {
                    if (str_contains($url, 'package.json')) {
                        return $typesPackageJsonResponse;
                    }

                    return $flatResponse;
                }

                return $noTypesResponse;
            }
        );

        $result = $this->resolver->resolve('mypackage', '1.0.0');

        $this->assertSame([
            'https://cdn.jsdelivr.net/npm/@types/mypackage@1.0.0/package.json',
            'https://cdn.jsdelivr.net/npm/@types/mypackage@1.0.0/index.d.ts',
        ], $result);
    }

    public function testResolveScopedPackageWithFallbackToTypes(): void
    {
        $noTypesResponse = $this->createResponseMock(200, ['name' => '@scope/name']);
        $typesPackageJsonResponse = $this->createResponseMock(200, [
            'name' => '@types/scope/name',
            'types' => 'index.d.ts',
        ]);
        $flatResponse = $this->createResponseMock(200, [
            'files' => [
                ['name' => '/index.d.ts'],
            ],
        ]);

        $this->client->method('request')->willReturnCallback(
            static function (string $method, string $url) use ($noTypesResponse, $typesPackageJsonResponse, $flatResponse): ResponseInterface {
                if (str_contains($url, '@types/scope__name')) {
                    if (str_contains($url, 'package.json')) {
                        return $typesPackageJsonResponse;
                    }

                    return $flatResponse;
                }

                return $noTypesResponse;
            }
        );

        $result = $this->resolver->resolve('@scope/name', '1.0.0');

        $this->assertSame([
            'https://cdn.jsdelivr.net/npm/@types/scope__name@1.0.0/package.json',
            'https://cdn.jsdelivr.net/npm/@types/scope__name@1.0.0/index.d.ts',
        ], $result);
    }

    public function testResolveReturnsEmptyArrayWhenPackageNotFound(): void
    {
        $response = $this->createResponseMock(404, []);
        $this->client->method('request')->willReturn($response);

        $result = $this->resolver->resolve('nonexistent', '1.0.0');

        $this->assertSame([], $result);
    }

    public function testResolveFiltersOnlyDtsFiles(): void
    {
        $packageJsonResponse = $this->createResponseMock(200, [
            'name' => 'mypackage',
            'types' => 'index.d.ts',
        ]);
        $flatResponse = $this->createResponseMock(200, [
            'files' => [
                ['name' => '/index.d.ts'],
                ['name' => '/index.js'],
                ['name' => '/index.js.map'],
                ['name' => '/style.css'],
                ['name' => '/types/helper.d.ts'],
                ['name' => '/types/helper.js'],
            ],
        ]);

        $this->client->method('request')->willReturnCallback(
            static function (string $method, string $url) use ($packageJsonResponse, $flatResponse): ResponseInterface {
                if (str_contains($url, 'package.json')) {
                    return $packageJsonResponse;
                }

                return $flatResponse;
            }
        );

        $result = $this->resolver->resolve('mypackage', '1.0.0');

        $this->assertSame([
            'https://cdn.jsdelivr.net/npm/mypackage@1.0.0/package.json',
            'https://cdn.jsdelivr.net/npm/mypackage@1.0.0/index.d.ts',
            'https://cdn.jsdelivr.net/npm/mypackage@1.0.0/types/helper.d.ts',
        ], $result);
    }

    private function createResponseMock(int $statusCode, array $data): ResponseInterface&MockObject
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn($statusCode);

        if (200 === $statusCode) {
            $response->method('toArray')->willReturn($data);
        }

        return $response;
    }
}
