<?php

declare(strict_types=1);

namespace PsrDiscovery\Implementations\Psr3;

use Override;
use Psr\Log\LoggerInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Contracts\Implementations\Psr3\LogsContract;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Implementation;

final class Logs extends Implementation implements LogsContract
{
    private static ?CandidatesCollection $candidates = null;

    private static ?CandidatesCollection $extendedCandidates = null;

    private static ?LoggerInterface $using = null;

    #[Override]
    public static function add(CandidateEntity $candidate): void
    {
        parent::add($candidate);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function allCandidates(): CandidatesCollection
    {
        if (self::$extendedCandidates instanceof CandidatesCollection) {
            return self::$extendedCandidates;
        }

        $extendedCandidates = CandidatesCollection::create();
        self::$extendedCandidates = $extendedCandidates;
        self::refreshExtendedCandidates();

        return $extendedCandidates;
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function candidates(): CandidatesCollection
    {
        if (self::$candidates instanceof CandidatesCollection) {
            return self::$candidates;
        }

        self::$candidates = CandidatesCollection::create();

        // psr-mock/log-implementation is not published yet. Its candidate goes here, ahead of the others, when it is.

        self::$candidates->add(CandidateEntity::create(
            package: 'colinodell/psr-testlogger',
            version: '^1.0',
            builder: static fn (string $class = '\ColinODell\PsrTestLogger\TestLogger'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'metasyntactical/inmemory-logger',
            version: '^2.0',
            builder: static fn (string $class = '\MetaSyntactical\Log\InMemoryLogger\InMemoryLogger'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'fig/log-test',
            version: '^1.0',
            builder: static fn (string $class = '\Psr\Log\Test\TestLogger'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'apix/log',
            version: '^1.0',
            builder: static fn (string $class = '\Apix\Log\Logger'): object => new $class(),
        ));

        return self::$candidates;
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function discover(): ?LoggerInterface
    {
        if (self::$using instanceof LoggerInterface) {
            return self::$using;
        }

        return Discover::log();
    }

    #[Override]
    public static function discoveries(): array
    {
        return Discover::logs();
    }

    #[Override]
    public static function prefer(string $package): void
    {
        parent::prefer($package);
        self::refreshExtendedCandidates();
    }

    #[Override]
    public static function set(CandidatesCollection $candidates): void
    {
        self::$candidates ??= CandidatesCollection::create();
        parent::set($candidates);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function singleton(): ?LoggerInterface
    {
        if (self::$using instanceof LoggerInterface) {
            return self::$using;
        }

        return Discover::log(singleton: true);
    }

    #[Override]
    public static function use(?LoggerInterface $instance): void
    {
        self::$using = $instance;
    }

    #[Override]
    public static function using(): ?LoggerInterface
    {
        return self::$using;
    }

    private static function refreshExtendedCandidates(): void
    {
        $extendedCandidates = self::$extendedCandidates;

        if (! $extendedCandidates instanceof CandidatesCollection) {
            return;
        }

        $extendedCandidates->set(self::candidates());

        $extendedCandidates->add(CandidateEntity::create(
            package: 'yiisoft/log',
            version: '^1.0 | ^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'graylog2/gelf-php',
            version: '^1.2 | ^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'monolog/monolog',
            version: '^1.11 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'google/cloud-logging',
            version: '^1.22 | ^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'neos/flow-log',
            version: '^7.0 | ^8.0 | ^9.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'symfony/http-kernel',
            version: '^3.4 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'symfony/console',
            version: '^3.4 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'illuminate/log',
            version: '^12.0 | ^13.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cakephp/log',
            version: '^4.0 | ^5.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'tempest/log',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'tempest/framework',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'drupal/core',
            version: '^11.0 | ^12.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'codeigniter4/framework',
            version: '^4.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'typo3/cms-core',
            version: '^11.0 | ^12.0 | ^13.0 | ^14.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'topthink/framework',
            version: '^6.0 | ^8.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'consolidation/log',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'rollbar/rollbar',
            version: '^3.0 | ^4.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'tracy/tracy',
            version: '^2.6',
            builder: static fn (): null => null,
        ));
    }
}
