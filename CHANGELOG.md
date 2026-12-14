# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.7.0] - 2026-12-13

### Added

-   [`fig/log-test`](https://github.com/php-fig/log-test) `^1.0`, the test logger of PHP-FIG, is instantiated automatically. It ranks with the other test loggers, after `colinodell/psr-testlogger` and `metasyntactical/inmemory-logger` and ahead of `apix/log`: where it is installed next to `apix/log`, `Discover::log()` now returns `Psr\Log\Test\TestLogger`.
-   `Discover::logs()` lists the loggers of four frameworks and three tools: [`drupal/core`](https://github.com/drupal/core) `^11.0 | ^12.0`, [`codeigniter4/framework`](https://github.com/codeigniter4/framework) `^4.0`, [`typo3/cms-core`](https://github.com/TYPO3-CMS/core) `^11.0 | ^12.0 | ^13.0 | ^14.0`, [`topthink/framework`](https://github.com/top-think/framework) `^6.0 | ^8.0`, [`consolidation/log`](https://github.com/consolidation/log) `^1.0 | ^2.0 | ^3.0`, [`rollbar/rollbar`](https://github.com/rollbar/rollbar-php) `^3.0 | ^4.0` and [`tracy/tracy`](https://github.com/nette/tracy) `^2.6`. Each needs configuration, so none is instantiated.

### Removed

-   `illuminate/log` is listed from 12 only (`^12.0 | ^13.0`). Laravel 7 to 11 are end-of-life, and `Discover::logs()` no longer lists the package on those releases.
-   `laminas/laminas-log` is no longer listed. The package is abandoned in favour of Monolog and its repository is archived, and its last release declares no PHP version above 8.3. It was never instantiated, so `Discover::log()` returns what it did.

## [1.6.0] - 2026-12-13

### Added

-   `Discover::logs()` lists [`tempest/log`](https://github.com/tempestphp/tempest-log) `^1.0 | ^2.0 | ^3.0`, the logger of Tempest, and `tempest/framework`, which replaces it. `Tempest\Log\GenericLogger` needs a log configuration and an event bus, so it is not instantiated.

## [1.5.0] - 2026-12-12

### Changed

-   `yiisoft/log` is now among the candidates that need configuration. `Discover::log()` built `Yiisoft\Log\Logger` without targets, which accepts every record and writes it nowhere; it now returns the next candidate, or `null`. `Discover::logs()` still lists the package.

## [1.4.0] - 2026-12-12

### Changed

-   `graylog2/gelf-php` is now among the candidates that need configuration. `Discover::log()` built `Gelf\Logger` with its default transport, which sends every record over UDP to `127.0.0.1:12201`; it now returns the next candidate, or `null`. `Discover::logs()` still lists the package.

### Removed

-   The candidate for `psr-mock/log-implementation`. No package of that name has been published, so it never matched. It returns when the package exists.

## [1.3.0] - 2026-12-09

### Added

-   Support for [`symfony/http-kernel`](https://github.com/symfony/http-kernel) `^3.4 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0`, among the candidates that need configuration. Its `Logger` could be built without arguments, but it writes to stderr, so it is listed and not built.
-   Support for [`symfony/console`](https://github.com/symfony/console) `^3.4 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0`, among the candidates that need configuration.
-   Support for [`illuminate/log`](https://github.com/illuminate/log) `^7.0 | ^8.0 | ^9.0 | ^10.0 | ^11.0 | ^12.0 | ^13.0`, among the candidates that need configuration.
-   Support for [`cakephp/log`](https://github.com/cakephp/log) `^4.0 | ^5.0`, among the candidates that need configuration.

### Changed

-   `neos/flow-log` is supported at `^7.0 | ^8.0 | ^9.0` instead of `^5.0 | ^6.0 | ^7.0 | ^8.0 | ^9.0`. Releases 5 and 6 cannot be installed on PHP 8.2, which this package requires.

## [1.2.0] - 2026-12-08

### Added

-   `Logs::using()` returns the instance set with `use()`, and `Discover::log()` now returns that instance instead of ignoring it.
-   Support for `google/cloud-logging` 2 and `neos/flow-log` 9, both among the candidates that need configuration.

### Changed

-   Require `psr-discovery/discovery` `^1.3`, which is what makes `Discover` honour `use()`.
-   `Logs::singleton()` and `Discover::log(singleton: true)` now return the same instance. Each used to keep its own.
-   `add()`, `prefer()` and `set()` no longer clear an instance set with `use()`. It stays in use until `use(null)`.
-   `metasyntactical/inmemory-logger` is supported at `^2.0` instead of `^1.0`. The older releases cannot be installed on PHP 8.2, which this package requires.

### Fixed

-   `Logs::prefer()` no longer discards the default candidates when it is the first call made to the registry.
-   The README's "Using a Specific Implementation" example passed a package name to `use()`, which accepts an instance.
-   `Logs::allCandidates()` and `Discover::logs()` now reflect `add()`, `prefer()` and `set()` calls made after the list was first read.
-   `laminas/laminas-log` was built as `Laminas\Log\Logger`, which is not a PSR-3 logger, so `Logs::discover()` threw a `TypeError` when it was the first installed candidate. Its PSR-3 adapter needs a logger with at least one writer, so the package moved to the candidates that need configuration: `Logs::allCandidates()` and `Discover::logs()` still list it, and `Discover::log()` no longer tries to build it.

## [1.1.0] - 2024-12-05

### Changed

-   Bump minimum supported PHP version to 8.2

## [1.0.1] - 2024-03-04

### Changed

-   Bump minimum supported PHP version to 8.1

## [1.0.0] - 2023-03-27

### Added

-   First release.
