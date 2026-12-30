<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Queries;

use Nip\Database\Query\Select;

class SelectQuery extends Select
{
    use WritesLiterals;

    private bool $locks = false;

    /** Reads the current rows and keeps them locked until the transaction ends. */
    public function lockForUpdate(): static
    {
        $this->locks = true;
        $this->isGenerated(false);

        return $this;
    }

    public function assemble()
    {
        return parent::assemble() . ($this->locks ? ' FOR UPDATE' : '');
    }
}
