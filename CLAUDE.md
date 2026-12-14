# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

`psr-discovery/log-implementations` is the PSR-3 (Logger) candidate registry of the [PSR Discovery](https://github.com/psr-discovery) suite: an ordered list of known `psr/log-implementation` packages, each with a version constraint and a closure that builds it. It holds no discovery logic. The engine (`PsrDiscovery\Discover`, `CandidatesCollection`, `CandidateEntity`, the abstract `Implementation`) lives in the separate `psr-discovery/discovery` repo, required here as `^1.3` and read from `vendor/psr-discovery/discovery`.

The other seven `*-implementations` repos share this layout, tooling and config file for file. `psr-discovery/all` is a metapackage that requires all eight.

## Commands

```bash
composer install
composer test            # pest, phpstan, psalm, rector (dry run), phpcs (dry run), in that order
composer pest            # tests only, random order
composer pest:coverage   # fails below 90% line coverage, writes coverage/clover.xml; needs pcov or xdebug
composer pest:mutate     # mutation testing, not part of composer test
vendor/bin/pest tests/Unit/Implementations/Psr3/LogsTest.php
vendor/bin/pest --filter "keeps the default candidates"
composer phpstan         # level max + strict rules
composer psalm           # errorLevel 1
composer rector          # dry run; composer rector:fix applies
composer phpcs           # src and tests, dry run; composer phpcs:fix applies
```

- Tests are in `tests/Unit/Implementations/Psr3/LogsTest.php`. The registry and `Discover` keep process-global static state and Pest runs in random order, so `beforeEach` resets both by reflection. Keep that when adding tests.
- The implementations the registry can build are dev dependencies, so the suite runs the real builders. For each package in the `installed implementations` dataset, a test builds the candidate, prefers it, and expects `Discover::log()` to return the same class. That fails for a wrong class name, a wrong constructor call, and a version range that excludes the installed release. Not covered this way: the candidates that need configuration, which are never built. `fig/log-test` 1.0.0 requires `psr/log` `^1.1.1`, so the lowest install resolves `psr/log` 1.1.1 and the suite no longer runs against 1.0.
- `composer.lock` is gitignored, so installs always resolve the newest versions the constraints allow.
- `mise.toml` pins PHP 8.2, the version CI lints and analyses on. Run `mise trust` once in this checkout.
- php-cs-fixer formats `src/` and `tests/`. Rector, PHPStan and Psalm only look at `src/`.
- `composer pest:coverage` fails below 90% line coverage and writes the Clover report CI reads, `coverage/clover.xml` (gitignored). The suite covers every line of `src/`; the minimum leaves a contribution some room and is not the target. `composer pest:mutate` runs Pest's mutation testing and is not part of `composer test` or CI.
- `phpunit.xml.dist` fails the run on a risky test and on a warning raised by this repo's own code. Pest 3 ignores PHPUnit's `failOnDeprecation`: a test that triggers a deprecation is counted as `deprecated` and the exit code stays 0. `vendor/bin/pest --display-deprecations` shows where each one comes from. On PHP 8.4 and newer, older releases of the implementations raise some.
- CI (`.github/workflows/ci.yml`) runs on pull requests and pushes to `1.x`: the tests on PHP 8.2, 8.3, 8.4, 8.5 and 8.6, each with the lowest and the highest versions the constraints allow; then on PHP 8.2 the coverage job, PHPStan, Psalm, Rector, php-cs-fixer, `composer validate --strict` and `composer-normalize --dry-run` (keep `composer.json` in normalized key order). That last command is the standalone `ergebnis/composer-normalize` tool, which `setup-php` installs in CI; it is not a dev dependency, so it is not in `vendor/bin`. A last job, `Required`, fails unless every other job succeeded. It is the only status check branch protection on `1.x` requires, so the job matrix can change without touching the protection rules. On pull requests one more job, `Integration`, calls the workflow of `psr-discovery/integration-tests` with the pull request's commit: it installs that commit into applications built on Laravel, Symfony, the Auth0 SDK and others, on each of those PHP versions, and checks what is discovered there. `Required` does not wait for it, so a failure there informs the review and does not block the merge.
- The `Coverage` job runs `composer pest:coverage` and passes the Clover report to `evansims/coverlint`, which writes the job summary and fails the job below 90%. Its weights count lines only, so its score is the line coverage Pest prints. The step also runs after a failed test run, as long as a report was written. The action is pinned to the commit of a release, which pins the binary it downloads too; Dependabot moves the pin. On a push to `1.x` the `Coverage badge` job commits the badge coverlint drew as `coverage.svg` to the orphan `coverlint` branch, and the README shows that file. `Required` does not wait for that job.
- On PHP 8.4 and newer the CI test jobs install with `--ignore-platform-req=php+`, and a local install needs the same flag: `metasyntactical/inmemory-logger` declares no PHP version above 8.3. The flag ignores only the upper bound of PHP requirements.
- The dev tools are the newest majors that run on PHP 8.2: Pest 3 (PHPUnit 11), PHPStan 2, Psalm 7, Rector 2 and php-cs-fixer 3. Pest 4 needs PHP 8.3. Checked on PHP 8.6: pest, phpstan, psalm and rector work, and php-cs-fixer stops because it knows PHP syntax only up to 8.5 (`PHP_CS_FIXER_IGNORE_ENV=1` overrides that).

## Architecture

Two files hold everything: `src/Implementations/Psr3/Logs.php` (`final class Logs extends Implementation implements LogsContract`) and its interface `src/Contracts/Implementations/Psr3/LogsContract.php`. Keep them in sync.

`PsrDiscovery\` maps to `src/` here and in every other suite package, so these classes share one namespace with the core's. Everything is static and process-global.

Registry API (shown for `Logs`):

- `candidates()` lazily builds the ordered `CandidatesCollection` of implementations that can be constructed with no configuration. Order is priority: the first installed match wins. Mock libraries come first on purpose: `colinodell/psr-testlogger`, `metasyntactical/inmemory-logger` and `fig/log-test` here, in that order. `fig/log-test` is the `Psr\Log\Test\TestLogger` that `psr/log` 1 shipped: its release 1.0.0 holds no class and requires `psr/log` `^1.1.1`, which has it, and from 1.1.0 the package ships the class for `psr/log` 2 and 3. `psr-mock/log-implementation` is not published (its repository holds a licence and a README), so its candidate was removed in 1.4.0, and a comment at the top of `candidates()` marks where it goes when the package exists.
- `allCandidates()` is `candidates()` plus implementations that are recognised but need configuration to construct (their builder is `static fn (): null => null`). Here it adds eighteen such entries: `yiisoft/log` (its `Logger` can be built without arguments, but then has no targets and writes every record nowhere, so it is listed and not built), `graylog2/gelf-php` (its `Logger` can be built without arguments, but then sends every record over UDP to `127.0.0.1:12201`, so it is listed and not built), `monolog/monolog`, `google/cloud-logging`, `neos/flow-log`, `symfony/http-kernel` (its `Logger` can be built without arguments, but it writes to stderr, so it is listed and not built), `symfony/console`, `illuminate/log`, `cakephp/log`, `tempest/log` (its `GenericLogger` needs a `LogConfig` and an `EventBus`), `tempest/framework`, which replaces `tempest/log`, and seven loggers of frameworks and tools that take configuration: `drupal/core` (`LoggerChannel`, a channel name), `codeigniter4/framework` (`Logger`, its config object), `typo3/cms-core` (`Logger`, a name), `topthink/framework` (`think\Log`, the application), `consolidation/log` (`Logger`, a console output), `rollbar/rollbar` (`RollbarLogger`, its settings) and `tracy/tracy` (`TracyToPsrLoggerAdapter`, a Tracy logger). Of those, `drupal/core` starts at 11, the oldest major that gets fixes, `typo3/cms-core` at 11, the oldest that installs on PHP 8.2, `topthink/framework` at 6, the first major whose `think\Log` implements PSR-3, `rollbar/rollbar` at 3, its first major for PHP 8, and `tracy/tracy` at 2.6.0, the first release with the adapter. A test holds those bounds. The seven were read in the upstream source and not installed. `Discover` keeps the collection object it is first given, so `add()`, `prefer()` and `set()` rebuild that object in place through `refreshExtendedCandidates()`.
- `discover()`, `singleton()` and `discoveries()` delegate to `Discover::log()`, `Discover::log(singleton: true)` and `Discover::logs()` in the core, unless `use()` supplied an instance. The registry keeps no singleton of its own, so `Logs::singleton()` and `Discover::log(singleton: true)` return the same object.
- `add()`, `prefer()` and `set()` change the candidates collection and rebuild the `allCandidates()` list. They leave an instance set with `use()` in place.
- `use(?LoggerInterface $instance)` pins an instance and `using()` returns it. `Discover::log()` asks `using()` before it looks at any candidate, so the pinned instance is returned there too, with or without `singleton: true`. `use(null)` returns to discovery.

What the core does with this class, and what follows from it:

- `Discover` builds the name of the registry class, `Implementations\Psr3\Logs` below its own namespace, and calls `using()`, `candidates()` and `allCandidates()` on it. The name is not a literal, so a build whose namespace a prefixing tool renamed still finds its registry. Renaming the class, its namespace or those methods makes discovery throw `SupportPackageNotFoundException` until `discovery` is changed and released too.
- A candidate matches when `Composer\InstalledVersions::satisfies()` accepts its package name and constraint. The implementation class itself is never checked, and builders name it as a string default (`string $class = '\Vendor\Client'`) so nothing needs it installed. The analysers cannot see a wrong class name or constructor argument in a builder. The `installed implementations` tests can, but only for packages in `require-dev`; for anything else, check the upstream source at the lowest and the highest version of the range.
- `CandidatesCollection` is keyed by package name. Adding a second entry for the same package replaces the first, so two version ranges of one package cannot map to different classes.
- `Discover` remembers the matched candidate per interface until the candidate list changes. A `prefer()`, `add()` or `set()` made after a discovery takes effect on the next `Discover::log()` call and replaces its singleton.
- `Discover` also keeps the collection object it first received. A test that resets only the registry's private statics changes what `Logs::candidates()` returns but not what `Discover` iterates, and tests run in random order. That is why `beforeEach` here resets `Discover`'s statics too.

## Changing the candidate list

This is what nearly every change to this repo is.

1. Add or edit a `CandidateEntity::create(package:, version:, builder:)` call in `candidates()` (constructible with no configuration) or `refreshExtendedCandidates()` (needs configuration, builder returns null; these are what `allCandidates()` adds to `candidates()`). Position sets priority. Constraints are written `'^5.0 | ^6.0 | ^7.0'`.
2. Builders follow `static fn (string $class = '\Vendor\Class'): object => new $class()`, passing constructor dependencies as named arguments when needed.
3. Update the "Implementations" lists in `README.md` and add a `CHANGELOG.md` entry.
4. Update the expected package lists in the "priority order" and `allCandidates()` tests. If the package can be installed next to the others, also add it to `require-dev` with the same range (written with `||`, as `composer-normalize` wants) and to the `installed implementations` dataset.

A framework major that has reached end-of-life can be dropped from a range. Laravel is accepted from 12: the terms `^7.0` to `^11.0` were removed from `illuminate/log`, once 11 stopped getting fixes. No `conflict` entry was added, so an application on one of those releases that updates this package no longer finds `illuminate/log` in `Discover::logs()`. The cells of a dropped major leave `integration-tests` before the range is narrowed here, because its CI runs against the released packages.

A candidate whose package Packagist marks as abandoned is removed. `laminas/laminas-log` went this way in December 2026: abandoned in favour of Monolog, its repository archived, and without a release for PHP 8.4. `bin/integrate outdated` of `integration-tests` reports an abandoned candidate, so the next one shows up there.

## Conventions

Enforced by php-cs-fixer (`src/` and `tests/`) and rector (`src/`), so run `composer phpcs:fix` instead of formatting by hand: `declare(strict_types=1)`, `final` classes, Yoda comparisons, `! $x` spacing, static closures, trailing commas in multiline lists, and class members sorted alphabetically within their visibility group (a new method goes in alphabetical position, not at the end). Static closures are not enforced in `tests/`, where Pest binds each test closure to the test case. Psalm reports a method that overrides or implements another without `#[Override]`.

Commit subjects in the history use `feat:`, `fix:`, `chore:`, `docs:`, `change:` and `release: X.Y.Z`. `CHANGELOG.md` follows Keep a Changelog and credits the contributor and PR. Releases are tagged `X.Y.Z` on `1.x`.
