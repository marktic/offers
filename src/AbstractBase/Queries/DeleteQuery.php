<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Queries;

use Nip\Database\Query\Delete;

class DeleteQuery extends Delete
{
    use WritesLiterals;
}
