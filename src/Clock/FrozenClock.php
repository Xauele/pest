<?php

declare(strict_types=1);

namespace Pest\Clock;

use DateInvalidTimeZoneException;
use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Pest\Exceptions\InvalidArgumentException;
use Psr\Clock\ClockInterface;

final class FrozenClock implements ClockInterface
{
    private function __construct(private DateTimeImmutable $now) {}

    public static function at(DateTimeInterface|string $moment, DateTimeZone|string|null $timezone = null): self
    {
        $timezone = self::timezone($timezone ?? date_default_timezone_get());

        return new self(self::moment($moment, $timezone));
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    public function travel(string $modifier): self
    {
        try {
            $this->now = $this->now->modify($modifier);
        } catch (DateMalformedStringException) {
            throw new InvalidArgumentException(sprintf('The modifier [%s] is not a valid date modifier, such as "+1 day".', $modifier));
        }

        return $this;
    }

    public function travelTo(DateTimeInterface|string $moment): self
    {
        $this->now = self::moment($moment, $this->now->getTimezone());

        return $this;
    }

    private static function moment(DateTimeInterface|string $moment, DateTimeZone $timezone): DateTimeImmutable
    {
        if ($moment instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($moment)->setTimezone($timezone);
        }

        try {
            return new DateTimeImmutable($moment, $timezone)->setTimezone($timezone);
        } catch (DateMalformedStringException) {
            throw new InvalidArgumentException(sprintf('The moment [%s] is not a valid date and time, such as "2026-02-01 08:00".', $moment));
        }
    }

    private static function timezone(DateTimeZone|string $timezone): DateTimeZone
    {
        if ($timezone instanceof DateTimeZone) {
            return $timezone;
        }

        try {
            return new DateTimeZone($timezone);
        } catch (DateInvalidTimeZoneException) {
            throw new InvalidArgumentException(sprintf('The time zone [%s] is not valid, such as "Europe/Warsaw".', $timezone));
        }
    }
}
