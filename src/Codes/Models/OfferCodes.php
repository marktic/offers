<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Models;

use Marktic\Offers\AbstractBase\Models\OffersRepository;
use Marktic\Offers\Codes\Models\Traits\OfferCodesTrait;

class OfferCodes extends OffersRepository
{
    use OfferCodesTrait;
}
