<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Models;

use Marktic\Offers\AbstractBase\Models\OffersRepository;
use Marktic\Offers\Offers\Models\Traits\OffersTrait;

class Offers extends OffersRepository
{
    use OffersTrait;
}
