<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Types;

use DateTimeImmutable;
use DateTimeZone;

/** The calendar period in which claims count towards the limit per subject. */
enum LimitPeriod: string
{
    case Month = 'month';
    case Year = 'year';

    /** When the period that contains the given moment started, in the given timezone. */
    public function start(DateTimeImmutable $at, DateTimeZone $timezone): DateTimeImmutable
    {
        $local = $at->setTimezone($timezone);
        $month = $this === self::Year ? 1 : (int) $local->format('n');

        return $local->setDate((int) $local->format('Y'), $month, 1)->setTime(0, 0);
    }

    /** When the next period starts, so when a subject can claim again. */
    public function next(DateTimeImmutable $at, DateTimeZone $timezone): DateTimeImmutable
    {
        return $this->start($at, $timezone)->modify('+1 ' . $this->value);
    }
}
