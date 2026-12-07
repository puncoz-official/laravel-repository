# Testing & Contributing

Contributions are welcome and appreciated. Before opening a pull request, please review the full [CONTRIBUTING.md](https://github.com/puncoz-official/laravel-repository/blob/main/.github/CONTRIBUTING.md) guidelines on GitHub.

## Running the Test Suite

The test suite uses [Pest](https://pestphp.com) on top of [Orchestra Testbench](https://packages.tools/testbench) with an in-memory SQLite database—no external services are required.

```bash
composer install
composer test           # run the Pest test suite
composer test-coverage  # run the suite with code coverage (requires Xdebug or PCOV)
composer analyse        # run PHPStan (Larastan) static analysis on src/ and config/
```

### Test Layout

- `tests/Unit` — covers standalone classes such as `CacheKey`, `DataArraySerializer`, and `CustomParamBag`.
- `tests/Feature` — boots the package inside Testbench and covers `LaravelRepositoryServiceProvider`, the `make:repository`, `make:transformer`, and `make:filter` commands, `LaravelRepository`, and `CacheableRepository`.
- Generator command tests write into a temporary base path that is cleaned up after each test.

Static analysis configuration lives in `phpstan.neon.dist` (Larastan level 5 with `checkOctaneCompatibility` enabled). CI runs Pest and PHPStan across supported PHP and Laravel versions.

## Working on the Documentation

The documentation site is built with [VitePress](https://vitepress.dev/) from the `/docs` directory.

```bash
npm install
npm run docs:dev      # start local dev server with hot reload
npm run docs:build    # build production static site
npm run docs:preview  # preview the production build locally
```

## Pull Request Guidelines

- Follow the repository's coding standards (checked by PHP-CS-Fixer and PHPStan in CI).
- Include Pest tests for any new feature or bug fix.
- Update documentation (`README.md` and `/docs`) when changing behavior or adding features.
- Keep pull requests focused—one pull request per feature or fix.
- Respect semantic versioning ([SemVer 2.0.0](https://semver.org/)) and avoid breaking public APIs.

## Security Vulnerabilities

Please review the [security policy](https://github.com/puncoz-official/laravel-repository/security/policy) on GitHub to report security vulnerabilities responsibly.
