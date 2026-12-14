<?php

declare(strict_types=1);

use Composer\Semver\Constraint\ConstraintInterface;
use Composer\Semver\{Semver, VersionParser};
use Psr\Log\LoggerInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Psr3\Logs;

beforeEach(function (): void {
    foreach ([Logs::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons', 'snapshots'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

it('keeps the default candidates when prefer() is the first call', function (): void {
    Logs::prefer('apix/log');

    $packages = array_keys(Logs::candidates()->all());

    expect($packages[0] ?? null)->toBe('apix/log');
    expect($packages)->toContain('colinodell/psr-testlogger');
});

it('reports the instance passed to use() through using()', function (): void {
    $instance = mock(LoggerInterface::class);
    Logs::use($instance);

    expect(Logs::using())->toBe($instance);
});

it('makes Discover::log() return the instance passed to use()', function (): void {
    $instance = mock(LoggerInterface::class);
    Logs::use($instance);

    expect(Discover::log())->toBe($instance);
});

it('adds to the list allCandidates() already returned', function (): void {
    $all = Logs::allCandidates();

    Logs::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));

    expect($all->has('vendor/custom'))->toBeTrue();
});

it('replaces the list allCandidates() already returned when set() is called', function (): void {
    $all = Logs::allCandidates();

    Logs::set(CandidatesCollection::create([
        'vendor/custom' => CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect($all->has('vendor/custom'))->toBeTrue();
    expect($all->has('apix/log'))->toBeFalse();
});

it('reorders the list allCandidates() already returned when prefer() is called', function (): void {
    $all = Logs::allCandidates();

    Logs::prefer('apix/log');

    expect(array_key_first($all->all()))->toBe('apix/log');
});

it('keeps the candidates that need configuration when set() is called', function (): void {
    $all = Logs::allCandidates();

    Logs::set(CandidatesCollection::create());

    expect($all->has('monolog/monolog'))->toBeTrue();
});

it('shares its singleton with Discover', function (): void {
    Logs::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(LoggerInterface::class)),
    ]));

    expect(Logs::singleton())->toBe(Discover::log(singleton: true));
});

it('keeps the instance passed to use() when its candidates change', function (): void {
    $instance = mock(LoggerInterface::class);
    Logs::use($instance);

    Logs::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));
    Logs::prefer('vendor/custom');
    Logs::set(CandidatesCollection::create());

    expect(Logs::using())->toBe($instance);
});
it('offers the logger of a framework or a tool only as a candidate that needs configuration', function (string $package): void {
    expect(Logs::candidates()->has($package))->toBeFalse()
        ->and(Logs::allCandidates()->has($package))->toBeTrue();
})->with(['drupal/core', 'codeigniter4/framework', 'typo3/cms-core', 'topthink/framework', 'consolidation/log', 'rollbar/rollbar', 'tracy/tracy']);

it('starts the range of a package at the right release', function (string $package, string $without, string $with): void {
    $version = Logs::allCandidates()->get($package)?->getVersion() ?? '';

    expect(Semver::satisfies($with, $version))->toBeTrue()
        ->and(Semver::satisfies($without, $version))->toBeFalse();
})->with([
    'drupal/core at 11, the oldest major that gets fixes' => ['drupal/core', '10.6.23', '11.0.0'],
    'typo3/cms-core at 11, the oldest major that installs on PHP 8.2' => ['typo3/cms-core', '10.4.37', '11.5.41'],
    'topthink/framework at 6, the first major with a PSR-3 logger' => ['topthink/framework', '5.1.42', '6.0.0'],
    'rollbar/rollbar at 3, its first major for PHP 8' => ['rollbar/rollbar', '2.1.0', '3.0.0'],
    'tracy/tracy at 2.6, the first release with a PSR-3 adapter' => ['tracy/tracy', '2.5.9', '2.6.0'],
]);

it('offers symfony/http-kernel only as a candidate that needs configuration', function (): void {
    expect(Logs::candidates()->has('symfony/http-kernel'))->toBeFalse()
        ->and(Logs::allCandidates()->has('symfony/http-kernel'))->toBeTrue();
});

it('offers neos/flow-log only at the releases that install on PHP 8.2', function (): void {
    $version = Logs::allCandidates()->get('neos/flow-log')?->getVersion() ?? '';

    expect(Semver::satisfies('9.2.5', $version))->toBeTrue()
        ->and(Semver::satisfies('7.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('6.3.21', $version))->toBeFalse()
        ->and(Semver::satisfies('5.3.28', $version))->toBeFalse();
});

dataset('installed implementations', [
    'colinodell/psr-testlogger',
    'metasyntactical/inmemory-logger',
    'fig/log-test',
    'apix/log',
]);

it('lists its candidates in priority order', function (): void {
    expect(array_keys(Logs::candidates()->all()))->toBe([
        'colinodell/psr-testlogger',
        'metasyntactical/inmemory-logger',
        'fig/log-test',
        'apix/log',
    ]);
});

it('appends the candidates that need configuration in allCandidates()', function (): void {
    expect(array_keys(Logs::allCandidates()->all()))->toBe([
        ...array_keys(Logs::candidates()->all()),
        'yiisoft/log',
        'graylog2/gelf-php',
        'monolog/monolog',
        'google/cloud-logging',
        'neos/flow-log',
        'symfony/http-kernel',
        'symfony/console',
        'illuminate/log',
        'cakephp/log',
        'tempest/log',
        'tempest/framework',
        'drupal/core',
        'codeigniter4/framework',
        'typo3/cms-core',
        'topthink/framework',
        'consolidation/log',
        'rollbar/rollbar',
        'tracy/tracy',
    ]);
});

it('lists tempest/framework at the releases of tempest/log, which it replaces', function (): void {
    $version = Logs::allCandidates()->get('tempest/log')?->getVersion() ?? '';

    expect(Logs::allCandidates()->get('tempest/framework')?->getVersion())->toBe($version)
        ->and(Semver::satisfies('1.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('3.21.0', $version))->toBeTrue()
        ->and(Semver::satisfies('0.0.7', $version))->toBeFalse();
});

it('lists illuminate/log from Laravel 12 and none of the releases before it', function (): void {
    $version = Logs::allCandidates()->get('illuminate/log')?->getVersion() ?? '';

    expect(Semver::satisfies('12.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('13.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('11.47.0', $version))->toBeFalse()
        ->and(Semver::satisfies('7.30.6', $version))->toBeFalse();
});

it('gives every candidate a version constraint Composer can parse', function (): void {
    $parser = new VersionParser();

    foreach (Logs::allCandidates()->all() as $candidate) {
        expect($parser->parseConstraints($candidate->getVersion()))->toBeInstanceOf(ConstraintInterface::class);
    }
});

it('discovers and builds each implementation installed for development', function (string $package): void {
    $candidate = Logs::candidates()->get($package);

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    Logs::prefer($package);

    expect($built)->toBeInstanceOf(LoggerInterface::class)
        ->and(Discover::log())->toBeInstanceOf($built::class);
})->with('installed implementations');

it('returns the same candidates collection on every call', function (): void {
    expect(Logs::candidates())->toBe(Logs::candidates())
        ->and(Logs::allCandidates())->toBe(Logs::allCandidates());
});

it('discovers a candidate passed to add() once it is preferred', function (): void {
    $instance = mock(LoggerInterface::class);
    Logs::add(CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance));
    Logs::prefer('pestphp/pest');

    expect(Logs::discover())->toBe($instance);
});

it('discovers only from the candidates passed to set()', function (): void {
    $instance = mock(LoggerInterface::class);
    Logs::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance),
    ]));

    expect(Logs::discover())->toBe($instance);
});

it('discovers nothing when no candidate is installed', function (): void {
    Logs::set(CandidatesCollection::create([
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect(Logs::discover())->toBeNull()
        ->and(Logs::singleton())->toBeNull();
});

it('builds a new instance on every discover() call', function (): void {
    Logs::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(LoggerInterface::class)),
    ]));

    expect(Logs::discover())->toBeInstanceOf(LoggerInterface::class)->not->toBe(Logs::discover());
});

it('returns one instance from singleton()', function (): void {
    Logs::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(LoggerInterface::class)),
    ]));

    expect(Logs::singleton())->toBeInstanceOf(LoggerInterface::class)->toBe(Logs::singleton());
});

it('returns the instance passed to use() from discover() and singleton()', function (): void {
    $instance = mock(LoggerInterface::class);
    Logs::use($instance);

    expect(Logs::discover())->toBe($instance)
        ->and(Logs::singleton())->toBe($instance);
});

it('returns to discovery when use() is given null', function (): void {
    $discovered = mock(LoggerInterface::class);
    Logs::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $discovered),
    ]));
    Logs::use(mock(LoggerInterface::class));
    Logs::use(null);

    expect(Logs::using())->toBeNull()
        ->and(Logs::discover())->toBe($discovered);
});

it('lists the installed candidates through discoveries()', function (): void {
    Logs::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => new stdClass()),
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    $packages = array_map(static fn (CandidateEntity $candidate): string => $candidate->getPackage(), Logs::discoveries());

    expect($packages)->toContain('pestphp/pest')->not->toContain('vendor/missing');
});
