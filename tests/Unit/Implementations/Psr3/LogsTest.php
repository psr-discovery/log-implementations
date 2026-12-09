<?php

declare(strict_types=1);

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
    Logs::prefer('yiisoft/log');

    $packages = array_keys(Logs::candidates()->all());

    expect($packages[0] ?? null)->toBe('yiisoft/log');
    expect($packages)->toContain('apix/log');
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

    Logs::prefer('yiisoft/log');

    expect(array_key_first($all->all()))->toBe('yiisoft/log');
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
it('offers laminas/laminas-log only as a candidate that needs configuration', function (): void {
    expect(Logs::candidates()->has('laminas/laminas-log'))->toBeFalse()
        ->and(Logs::allCandidates()->has('laminas/laminas-log'))->toBeTrue();
});
