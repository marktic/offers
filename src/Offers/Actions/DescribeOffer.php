<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Actions;

use Bytic\Actions\Action;
use Bytic\Actions\Behaviours\HasSubject\HasSubject;
use DateTimeImmutable;
use DateTimeZone;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Utility\OffersModels;
use Marktic\Offers\Utility\PackageConfig;

/**
 * The offer's limits as plain text, not escaped.
 *
 * @method Offer getSubject()
 */
class DescribeOffer extends Action
{
    use HasSubject;

    /** For example "2 claims per calendar month". */
    public function limit(): string
    {
        $offer = $this->getSubject();
        $limit = (int) $offer->redemption_limit_per_user;
        if ($limit === 0) {
            return OffersModels::offers()->getLabel('limit.unlimited');
        }

        return OffersModels::offers()->getLabel(
            'limit.' . ($offer->limit_period ?: 'lifetime') . ($limit === 1 ? '.one' : ''),
            ['count' => $limit],
        );
    }

    public function validUntil(): string
    {
        $until = $this->getSubject()->valid_until;

        return $until
            ? OffersModels::offers()->getLabel('valid_until.date', ['date' => self::date($until)])
            : OffersModels::offers()->getLabel('valid_until.none');
    }

    /** Offers store UTC times; people see local ones. */
    public static function date(DateTimeImmutable|string|null $utc, string $format = 'd.m.Y'): string
    {
        if ($utc === null || $utc === '') {
            return '';
        }
        $date = is_string($utc) ? new DateTimeImmutable($utc, new DateTimeZone('UTC')) : $utc;

        return $date->setTimezone(PackageConfig::timezone())->format($format);
    }
}
