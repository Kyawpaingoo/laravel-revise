<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Whole days in the store's time zone, first and last day included.
 */
final readonly class DateRange
{
    public function __construct(public CarbonImmutable $from, public CarbonImmutable $to) {}

    /**
     * Get the range of the given number of days that ends today.
     */
    public static function lastDays(int $days): self
    {
        $today = self::today();

        return new self($today->subDays($days - 1), $today);
    }

    /**
     * Get the range from the first day of this month until today.
     */
    public static function thisMonth(): self
    {
        $today = self::today();

        return new self($today->startOfMonth(), $today);
    }

    /**
     * Get the start of the current day in the store's time zone.
     */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::today(config()->string('shop.timezone'));
    }

    /**
     * Parse a day such as "2026-12-30", or return null when it is not a real date.
     */
    public static function parseDay(string $day): ?CarbonImmutable
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $day, $parts) !== 1
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return CarbonImmutable::createStrict((int) $parts[1], (int) $parts[2], (int) $parts[3], timezone: config()->string('shop.timezone'));
    }

    /**
     * Get the moment the range starts, in UTC like the database.
     */
    public function startsAt(): CarbonImmutable
    {
        return $this->from->utc();
    }

    /**
     * Get the first moment after the range, in UTC like the database.
     */
    public function endsBefore(): CarbonImmutable
    {
        return $this->to->addDay()->utc();
    }

    /**
     * List every day in the range, e.g. "2026-12-30".
     *
     * @return list<string>
     */
    public function days(): array
    {
        $days = [];

        for ($day = $this->from; $day <= $this->to; $day = $day->addDay()) {
            $days[] = $day->toDateString();
        }

        return $days;
    }
}
