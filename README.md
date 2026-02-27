# TypeScript Types Bundle

Symfony bundle that downloads TypeScript type definitions (`.d.ts` files) from npm packages via the jsDelivr CDN, enabling IDE autocompletion when using TypeScript with Symfony AssetMapper.

## Installation

```console
composer require --dev iq2i/typescript-types-bundle
```

If you don't use Symfony Flex, enable the bundle manually in `config/bundles.php`:

```php
return [
    IQ2i\TypescriptTypesBundle\IQ2iTypescriptTypesBundle::class => ['all' => true],
];
```

## Usage

Download TypeScript type definitions for all packages declared in `importmap.php`:

```console
php bin/console typescript:types:download
```

The command reads your `importmap.php` file, resolves type definitions for each versioned package, and downloads them into `assets/vendor/@types/<package>/`.

For scoped packages, the `/` separator is replaced with `__` (e.g. `@hotwired/stimulus` → `assets/vendor/@types/@hotwired/stimulus/`).

### tsconfig.json

After downloading, the command automatically creates or updates `tsconfig.json` at the root of your project with the appropriate `paths` configuration so your IDE can resolve the types:

```json
{
  "compilerOptions": {
    "paths": {
      "@hotwired/stimulus": ["./assets/vendor/@types/@hotwired/stimulus"]
    }
  }
}
```

If `tsconfig.json` already exists, only missing or outdated paths are added.

## Documentation

See [docs/index.md](docs/index.md) for the full documentation.

## License

This bundle is released under the [MIT License](LICENSE).
