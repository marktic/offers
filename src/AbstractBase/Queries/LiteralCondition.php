<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Queries;

use Nip\Database\Query\Condition\Condition;

class LiteralCondition extends Condition
{
    public function parseString($string, $values)
    {
        $parts = explode('?', (string) $string);
        $count = count($parts) - 1;
        if ($count === 1) {
            $values = [$values];
        }

        $sql = array_shift($parts);
        foreach ($parts as $index => $part) {
            $sql .= $this->getQuery()->literal($values[$index]) . $part;
        }

        return $sql;
    }
}
