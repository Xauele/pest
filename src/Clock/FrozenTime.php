<?php

declare(strict_types=1);

namespace Pest\Clock;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\FactoryImmutable;
use Closure;
use Symfony\Component\Clock\Clock as SymfonyClock;

/**
 * @internal
 */
final class FrozenTime
{
    private static ?FrozenClock $clock = null;

    /**
     * @var list<Closure(): void>
     */
    private static array $restorers = [];

    public static function freeze(FrozenClock $clock): FrozenClock
    {
        if (! self::$clock instanceof FrozenClock) {
            self::$restorers = self::restorersOfLibraryClocks();
        }

        self::$clock = $clock;

        if (class_exists(SymfonyClock::class)) {
            SymfonyClock::set($clock);
        }

        if (class_exists(Carbon::class)) {
            FactoryImmutable::getDefaultInstance()->setTestNow(fn (): CarbonInterface => Carbon::instance($clock->now()));
        }

        return $clock;
    }

    public static function release(): void
    {
        foreach (self::$restorers as $restore) {
            $restore();
        }

        self::$clock = null;
        self::$restorers = [];
    }

    /**
     * @return list<Closure(): void>
     */
    private static function restorersOfLibraryClocks(): array
    {
        $restorers = [];

        if (class_exists(SymfonyClock::class)) {
            $previousSymfonyClock = SymfonyClock::get();
            $restorers[] = fn () => SymfonyClock::set($previousSymfonyClock);
        }

        if (class_exists(Carbon::class)) {
            $carbonFactory = FactoryImmutable::getDefaultInstance();
            $previousCarbonTestNow = $carbonFactory->getTestNow();
            $restorers[] = fn () => $carbonFactory->setTestNow($previousCarbonTestNow);
        }

        return $restorers;
    }
}
