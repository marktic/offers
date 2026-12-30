<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Actions;

final readonly class AddOfferCodesResult
{
    public function __construct(
        public int $added,
        /** Codes left out because they were repeated or the offer already had them. */
        public int $skipped,
    ) {
    }
}
