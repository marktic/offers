<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Translations;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TranslationsTest extends TestCase
{
    public static function files(): iterable
    {
        foreach (['categories', 'offers', 'partners', 'redemptions'] as $model) {
            yield $model => ['mkt_offers-' . $model];
        }
    }

    #[DataProvider('files')]
    public function testModelTextsExistInBothLanguages(string $file): void
    {
        $folder = dirname(__DIR__, 2) . '/resources/lang/';
        $own = static fn (string $language): array => array_values(array_filter(
            array_keys(require $folder . $language . '/' . $file . '.php'),
            static fn (string $key): bool => str_starts_with($key, $file . '.')
        ));

        self::assertEqualsCanonicalizing($own('en'), $own('ro'));
    }
}
