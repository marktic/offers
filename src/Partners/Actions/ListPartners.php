<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Actions;

class ListPartners extends AbstractPartnerAction
{
    /** @return \Marktic\Offers\Partners\Models\Partner[] */
    public function handle(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        return $this->listRecords($filters, $limit, $offset);
    }
}
