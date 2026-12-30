<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Models;

use Marktic\Offers\AbstractBase\Models\OffersRepository;
use Marktic\Offers\Categories\Models\Traits\CategoriesTrait;

class Categories extends OffersRepository
{
    use CategoriesTrait;
}
