<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Actions;

use InvalidArgumentException;
use Nip\Records\Record;

/** Removes codes that nobody claimed. Claimed codes are part of the claim history and stay. */
class RemoveOfferCodes extends AbstractCodeAction
{
    /**
     * @param list<int> $codeIds
     * @return int How many codes were removed.
     */
    public function handle(int $offerId, array $codeIds, ?Record $tenant = null): int
    {
        foreach ($codeIds as $id) {
            if (!is_int($id) || $id < 1) {
                throw new InvalidArgumentException('Code ids must be positive integers.');
            }
        }

        return $this->transaction(function () use ($offerId, $codeIds, $tenant): int {
            // Claiming locks the offer too, so a code can't be claimed while it is removed.
            $this->lockOffer($offerId, $tenant);
            $removed = 0;
            foreach (array_chunk(array_values(array_unique($codeIds)), 500) as $ids) {
                $where = ' FROM ' . $this->codesTable() . ' WHERE offer_id = ? AND redemption_id IS NULL AND id IN ('
                    . $this->placeholders(count($ids)) . ')';
                $removed += (int) $this->database()->fetchColumn('SELECT COUNT(*)' . $where, [$offerId, ...$ids]);
                $this->database()->execute('DELETE' . $where, [$offerId, ...$ids]);
            }

            return $removed;
        });
    }
}
