<?php

declare(strict_types=1);

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Pest\Clock\FrozenClock;
use Pest\Clock\FrozenTime;
use Pest\Exceptions\InvalidArgumentException;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;

it('freezes the clock at the given moment in the given time zone', function (): void {
    $clock = freezeTime('2026-02-01 08:00:00', 'Europe/Warsaw');

    expect($clock)->toBeInstanceOf(ClockInterface::class)
        ->and($clock->now()->format(DATE_ATOM))->toBe('2026-02-01T08:00:00+01:00')
        ->and($clock->now())->toBe($clock->now());
});

it('freezes the clock at the current moment by default', function (): void {
    $before = new DateTimeImmutable;
    $clock = freezeTime();
    $after = new DateTimeImmutable;

    expect($clock->now())->toBeGreaterThanOrEqual($before)->toBeLessThanOrEqual($after)
        ->and($clock->now())->toBe($clock->now());
});

it('converts a date time object to the given time zone', function (): void {
    $clock = freezeTime(new DateTimeImmutable('2026-02-01 07:00:00', new DateTimeZone('UTC')), new DateTimeZone('Europe/Warsaw'));

    expect($clock->now()->format('Y-m-d H:i e'))->toBe('2026-02-01 08:00 Europe/Warsaw');
});

it('converts a moment with an offset to the given time zone', function (): void {
    $clock = freezeTime('2026-02-01T07:00:00+00:00', '+01:00');

    expect($clock->now()->format(DATE_ATOM))->toBe('2026-02-01T08:00:00+01:00');
});

it('travels across the change to summer time', function (): void {
    $clock = freezeTime('2026-03-29 01:30:00', 'Europe/Warsaw')->travel('+1 hour');

    expect($clock->now()->format('Y-m-d H:i T'))->toBe('2026-03-29 03:30 CEST');
});

it('travels to a moment in the time zone of the clock', function (): void {
    $clock = freezeTime('2026-02-01 08:00:00', 'Europe/Warsaw')->travelTo('2026-07-01 12:00:00');

    expect($clock->now()->format(DATE_ATOM))->toBe('2026-07-01T12:00:00+02:00');
});

it('refuses a value that is not valid', function (Closure $freeze, string $message): void {
    expect($freeze)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'moment' => [fn () => freezeTime('the day after tomorrow-ish'), 'The moment [the day after tomorrow-ish] is not a valid date and time, such as "2026-02-01 08:00".'],
    'time zone' => [fn () => freezeTime('2026-02-01', 'Europe/Atlantis'), 'The time zone [Europe/Atlantis] is not valid, such as "Europe/Warsaw".'],
    'modifier' => [fn () => freezeTime('2026-02-01')->travel('+1 fortnightish'), 'The modifier [+1 fortnightish] is not a valid date modifier, such as "+1 day".'],
]);

it('freezes the global clock of symfony', function (): void {
    $clock = freezeTime('2026-02-01 08:00:00', 'Europe/Warsaw');

    expect(Clock::get()->now()->format(DATE_ATOM))->toBe('2026-02-01T08:00:00+01:00');

    $clock->travel('+2 days');

    expect(Clock::get()->now()->format(DATE_ATOM))->toBe('2026-02-03T08:00:00+01:00');
});

it('freezes the clock of carbon', function (): void {
    $clock = freezeTime('2026-02-01 08:00:00', 'Europe/Warsaw');

    expect(Carbon::now('Europe/Warsaw')->format(DATE_ATOM))->toBe('2026-02-01T08:00:00+01:00')
        ->and(CarbonImmutable::now('Europe/Warsaw')->format(DATE_ATOM))->toBe('2026-02-01T08:00:00+01:00')
        ->and(Carbon::now()->getTimestamp())->toBe($clock->now()->getTimestamp());

    $clock->travel('+30 minutes');

    expect(Carbon::now('Europe/Warsaw')->format(DATE_ATOM))->toBe('2026-02-01T08:30:00+01:00');
});

it('freezes the time for the next test', function (): void {
    freezeTime('2001-01-01 00:00:00', 'UTC');

    expect(Carbon::now()->year)->toBe(2001);
});

it('releases the time after each test', function (): void {
    expect(Carbon::getTestNow())->toBeNull()
        ->and(Clock::get())->toBeInstanceOf(NativeClock::class)
        ->and(Carbon::now()->year)->not->toBe(2001);
});

it('gives back the clocks that the libraries had before', function (): void {
    $symfonyClock = new MockClock('1999-12-31 23:59:59');
    Clock::set($symfonyClock);
    Carbon::setTestNow('1999-12-31 23:59:59');

    freezeTime('2026-02-01 08:00:00');
    FrozenTime::release();

    expect(Clock::get())->toBe($symfonyClock)
        ->and(Carbon::now()->format('Y-m-d H:i:s'))->toBe('1999-12-31 23:59:59');

    Clock::set(new NativeClock);
    Carbon::setTestNow();
});

it('keeps the first clocks of the libraries when the time is frozen two times', function (): void {
    freezeTime('2026-02-01 08:00:00');
    freezeTime('2026-03-01 08:00:00');
    FrozenTime::release();

    expect(Carbon::getTestNow())->toBeNull()
        ->and(Clock::get())->toBeInstanceOf(NativeClock::class);
});

it('is a clock of the PSR-20 standard', function (): void {
    expect(FrozenClock::at('2026-02-01'))->toBeInstanceOf(ClockInterface::class);
});
