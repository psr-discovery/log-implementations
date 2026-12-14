**Lightweight library that discovers available [PSR-3 Log](https://www.php-fig.org/psr/psr-3/) implementations by searching for a list of well-known packages that implement the relevant interface, and returns an instance of the first one that is found.**

![coverage](https://raw.githubusercontent.com/psr-discovery/log-implementations/coverlint/coverage.svg)

This package is part of the [PSR Discovery](https://github.com/psr-discovery) utility suite, which also supports [PSR-20 Clocks](https://github.com/psr-discovery/clock-implementations), [PSR-18 HTTP Clients](https://github.com/psr-discovery/http-client-implementations), [PSR-17 HTTP Factories](https://github.com/psr-discovery/http-factory-implementations), [PSR-16 Simple Caches](https://github.com/psr-discovery/simple-cache-implementations), [PSR-14 Event Dispatchers](https://github.com/psr-discovery/event-dispatcher-implementations), [PSR-11 Containers](https://github.com/psr-discovery/container-implementations) and [PSR-6 Caches](https://github.com/psr-discovery/cache-implementations).

This is largely intended for inclusion in libraries like SDKs that wish to support PSR-3 Logs without requiring hard dependencies on specific implementations or demanding extra configuration by users.

-   [Requirements](#requirements)
-   [Implementations](#implementations)
-   [Installation](#installation)
-   [Usage](#usage)
-   [Handling Failures](#handling-failures)
-   [Singletons](#singletons)
-   [Mocking Priority](#mocking-priority)
-   [Preferring an Implementation](#preferring-an-implementation)
-   [Using a Specific Implementation](#using-a-specific-implementation)

## Requirements

-   PHP 8.2+
-   Composer 2.0+

Successful discovery requires the presence of a compatible implementation in the host application. This library does not install any implementations for you.

## Implementations

The following `psr/log-implementation` implementations are discovered and instantiated automatically:

-   [apix/log](https://github.com/apix/log) ^1.0

The following implementations can be discovered, but require manual instantiation due to their configuration requirements:

-   [cakephp/log](https://github.com/cakephp/log) ^4.0 | ^5.0
-   [codeigniter4/framework](https://github.com/codeigniter4/framework) ^4.0
-   [consolidation/log](https://github.com/consolidation/log) ^1.0 | ^2.0 | ^3.0
-   [drupal/core](https://github.com/drupal/core) ^11.0 | ^12.0
-   [google/cloud-logging](https://github.com/googleapis/google-cloud-php-logging) ^1.22 | ^2.0
-   [graylog2/gelf-php](https://github.com/bzikarsky/gelf-php) ^1.2 | ^2.0
-   [illuminate/log](https://github.com/illuminate/log) ^12.0 | ^13.0
-   [monolog/monolog](https://github.com/Seldaek/monolog) ^1.11 | ^2.0 | ^3.0
-   [neos/flow-log](https://github.com/neos/flow-log) ^7.0 | ^8.0 | ^9.0
-   [rollbar/rollbar](https://github.com/rollbar/rollbar-php) ^3.0 | ^4.0
-   [symfony/console](https://github.com/symfony/console) ^3.4 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0
-   [symfony/http-kernel](https://github.com/symfony/http-kernel) ^3.4 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0
-   [tempest/framework](https://github.com/tempestphp/tempest-framework) ^1.0 | ^2.0 | ^3.0
-   [tempest/log](https://github.com/tempestphp/tempest-log) ^1.0 | ^2.0 | ^3.0
-   [topthink/framework](https://github.com/top-think/framework) ^6.0 | ^8.0
-   [tracy/tracy](https://github.com/nette/tracy) ^2.6
-   [typo3/cms-core](https://github.com/TYPO3-CMS/core) ^11.0 | ^12.0 | ^13.0 | ^14.0
-   [yiisoft/log](https://github.com/yiisoft/log) ^1.0 | ^2.0

The following mock implementations are also available:

-   [colinodell/psr-testlogger](https://github.com/colinodell/psr-testlogger) ^1.0
-   [fig/log-test](https://github.com/php-fig/log-test) ^1.0
-   [metasyntactical/inmemory-logger](https://github.com/MetaSyntactical/inmemory-logger) ^2.0

If [a particular implementation](https://packagist.org/providers/psr/log-implementation) is missing that you'd like to see, please open a pull request adding support.

## Installation

```bash
composer require psr-discovery/log-implementations
```

## Usage

```php
use PsrDiscovery\Discover;

// Return an instance of the first discovered PSR-3 Log implementation, or null.
$log = Discover::log();

$log?->info('Hello World!');
```

Most loggers need configuration, such as a handler or a destination, and are not instantiated for you. When only such libraries are installed, as in a Laravel or Symfony application, `Discover::log()` returns `null`. See [Handling Failures](#handling-failures).

You can also use `Discover::logs()` to retrieve an array with all discovered implementations. This is useful if you want to support implementations that can't be instantiated without configuration.

```php
use PsrDiscovery\Discover;

$logs = Discover::logs();

foreach ($logs as $log) {
    echo sprintf('Discovered %s (supports %s)', $log->getPackage(), $log->getVersion());
}
```

## Handling Failures

If the library is unable to discover a suitable PSR-3 implementation, the `Discover::log()` discovery method will simply return `null`. This allows you to handle the failure gracefully, for example by falling back to a default implementation.

Example:

```php
use PsrDiscovery\Discover;

$log = Discover::log();

if ($log === null) {
    // No suitable Log implementation was discovered.
    // Fall back to a default implementation.
    $log = new DefaultLog();
}
```

## Singletons

By default, the `Discover::log()` method will always return a new instance of the discovered implementation. If you wish to use a singleton instance instead, simply pass `true` to the `$singleton` parameter of the discovery method.

Example:

```php
use PsrDiscovery\Discover;

// $log1 !== $log2 (default)
$log1 = Discover::log();
$log2 = Discover::log();

// $log1 === $log2
$log1 = Discover::log(singleton: true);
$log2 = Discover::log(singleton: true);
```

## Mocking Priority

This library will give priority to searching for a known, available mocking library before searching for a real implementation. This is to allow for easier testing of code that uses this library.

The expectation is that these mocking libraries will always be installed as development dependencies, and therefore if they are available, they are intended to be used.

## Preferring an Implementation

If you wish to prefer a specific implementation over others, you can `prefer()` it by package name:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr3\Logs;

// Prefer a specific implementation of PSR-3 over others.
Logs::prefer('apix/log');

// Return an instance of Apix\Log\Logger,
// or the next available from the list of candidates,
// Returns null if none are discovered.
$log = Discover::log();
```

This will cause the `log()` method to return the preferred implementation if it is available, otherwise, it will fall back to the default behavior.

Note that assigning a preferred implementation will give it priority over the default preference of mocking libraries.

## Using a Specific Implementation

If you wish to skip discovery and supply the implementation yourself, pass an instance to `use()`:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr3\Logs;

// Use this instance instead of discovering one.
Logs::use(new \Monolog\Logger('app'));

// Returns the instance passed to use().
$log = Discover::log();

// Pass null to return to normal discovery.
Logs::use(null);
```

The `log()` method returns that same instance on every call, with or without `singleton: true`, until you pass `null` to `use()`. `Logs::using()` returns the instance currently in use, or `null`.

---

This library is not produced or endorsed by, or otherwise affiliated with, the PHP-FIG.
