<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Queries;

use Nip\Database\Query\Insert;

class InsertQuery extends Insert
{
    use WritesLiterals;

    protected function parseData()
    {
        return ' VALUES ' . implode(', ', array_map(
            fn (array $row): string => $this->literal(array_values($row)),
            $this->parts['data'],
        ));
    }
}
