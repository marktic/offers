<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Models;

use Marktic\Offers\AbstractBase\Models\OffersRecord;
use Marktic\Offers\Categories\Models\Traits\CategoryTrait;

/**
 * @property int $id
 * @property string $uuid
 * @property int|string|null $tenant_id
 * @property string|null $tenant
 * @property string $name
 * @property string $slug
 * @property string|null $description
 */
class Category extends OffersRecord
{
    use CategoryTrait;
}
