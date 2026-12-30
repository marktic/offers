<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Queries;

use Nip\Database\Query\AbstractQuery;

/**
 * Writes strings as strings. bytic/database turns numeric ones into numbers,
 * so the code "0012" would be saved as 12, and it misreads values with a "?".
 */
trait WritesLiterals
{
    public function getCondition($string, $values = [])
    {
        return is_object($string) ? $string : (new LiteralCondition($string, $values))->setQuery($this);
    }

    public function literal(mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_bool($value) => $value ? '1' : '0',
            is_int($value), is_float($value) => (string) $value,
            $value instanceof AbstractQuery => '(' . $value->getString() . ')',
            // An empty list matches nothing.
            is_array($value) => '(' . ($value === [] ? 'NULL' : implode(', ', array_map($this->literal(...), $value))) . ')',
            default => "'" . $this->cleanData((string) $value) . "'",
        };
    }
}
