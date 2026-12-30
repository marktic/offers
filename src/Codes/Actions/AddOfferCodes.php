<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Actions;

use Marktic\Offers\Codes\CodeList;
use Nip\Records\Record;

class AddOfferCodes extends AbstractCodeAction
{
    private const CHUNK = 500;

    public function handle(int $offerId, CodeList $list, ?Record $tenant = null): AddOfferCodesResult
    {
        return $this->transaction(function () use ($offerId, $list, $tenant): AddOfferCodesResult {
            $this->lockUniqueCodeOffer($offerId, $tenant);
            $table = $this->codesTable();
            $now = $this->now();
            $added = 0;

            foreach (array_chunk($list->codes, self::CHUNK) as $codes) {
                $existing = array_column($this->database()->fetchAll(
                    'SELECT code FROM ' . $table . ' WHERE offer_id = ? AND code IN ('
                    . $this->placeholders(count($codes)) . ')',
                    [$offerId, ...$codes],
                ), 'code');
                $new = array_values(array_diff($codes, array_map('strval', $existing)));
                if ($new === []) {
                    continue;
                }

                $parameters = [];
                foreach ($new as $code) {
                    array_push($parameters, $offerId, $code, $now, $now);
                }
                $this->database()->execute(
                    'INSERT INTO ' . $table . ' (offer_id, code, created_at, updated_at) VALUES '
                    . implode(', ', array_fill(0, count($new), '(?, ?, ?, ?)')),
                    $parameters,
                );
                $added += count($new);
            }

            return new AddOfferCodesResult($added, count($list->codes) - $added + $list->repeated);
        });
    }
}
