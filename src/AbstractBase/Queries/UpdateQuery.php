<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Queries;

use Nip\Database\Query\Update;

class UpdateQuery extends Update
{
    use WritesLiterals;

    public function parseUpdate()
    {
        $fields = [];
        foreach ($this->parts['data'] as $data) {
            foreach ($data as $field => $value) {
                $fields[] = $this->protect($field) . ' = ' . $this->literal($value);
            }
        }

        return implode(', ', $fields);
    }
}
