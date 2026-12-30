<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Actions;

use Marktic\Offers\Offers\Models\Offer;

class CountOfferCodes extends AbstractCodeAction
{
    public function handle(Offer $offer): CodeCounts
    {
        $row = $this->database()->fetchOne(
            'SELECT COUNT(*) AS total, COUNT(redemption_id) AS claimed FROM ' . $this->codesTable()
            . ' WHERE offer_id = ?',
            [$offer->id],
        );

        return new CodeCounts((int) $row['total'], (int) $row['claimed']);
    }
}
