<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Models;

use Marktic\Offers\AbstractBase\Models\OffersRepository;
use Marktic\Offers\Redemptions\Models\Traits\RedemptionsTrait;

class Redemptions extends OffersRepository
{
    use RedemptionsTrait;
}
