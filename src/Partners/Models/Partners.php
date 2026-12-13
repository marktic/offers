<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Models;

use Marktic\Offers\AbstractBase\Models\OffersRepository;
use Marktic\Offers\Partners\Models\Traits\PartnersTrait;

class Partners extends OffersRepository
{
    use PartnersTrait;
}
