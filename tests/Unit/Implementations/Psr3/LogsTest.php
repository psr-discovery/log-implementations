<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr3\Logs;

beforeEach(function (): void {
    foreach ([Logs::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'singleton', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

it('keeps the default candidates when prefer() is the first call', function (): void {
    Logs::prefer('yiisoft/log');

    $packages = array_keys(Logs::candidates()->all());

    expect($packages[0] ?? null)->toBe('yiisoft/log');
    expect($packages)->toContain('laminas/laminas-log');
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
