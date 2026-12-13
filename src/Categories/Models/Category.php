<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Models;

use Marktic\Offers\AbstractBase\Models\OffersRecord;

/**
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string $slug
 * @property string|null $description
 */
class Category extends OffersRecord
{
}
