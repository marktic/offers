<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes;

use InvalidArgumentException;

/** Codes read from pasted text or a CSV file, without blanks and repeats. */
final class CodeList
{
    public const MAX_CODES = 10000;
    public const MAX_LENGTH = 191;

    private const HEADERS = ['code', 'codes', 'cod', 'coduri', 'coupon', 'voucher', 'promo code', 'discount code'];

    /** @var list<string> */
    public readonly array $codes;

    /** How many times a code was repeated in the input. */
    public readonly int $repeated;

    /** @param iterable<string> $codes */
    public function __construct(iterable $codes)
    {
        $unique = [];
        $repeated = 0;
        foreach ($codes as $code) {
            $code = trim($code);
            if ($code === '') {
                continue;
            }
            if (preg_match('/\A[^\p{C}]+\z/u', $code) !== 1 || mb_strlen($code, 'UTF-8') > self::MAX_LENGTH) {
                throw new InvalidArgumentException(
                    'Codes must be printable text of at most ' . self::MAX_LENGTH . ' characters.',
                );
            }
            // Prefixed, because PHP turns numeric string keys into integers.
            isset($unique['c' . $code]) ? ++$repeated : $unique['c' . $code] = $code;
        }
        if (count($unique) > self::MAX_CODES) {
            throw new InvalidArgumentException('At most ' . self::MAX_CODES . ' codes can be added at once.');
        }

        $this->codes = array_values($unique);
        $this->repeated = $repeated;
    }

    /** Codes separated by new lines, commas, semicolons or tabs. */
    public static function fromText(string $text): self
    {
        return new self(preg_split('/[\r\n,;\t]+/', self::withoutBom($text)) ?: []);
    }

    /** The first column of a comma, semicolon or tab separated file; a header row is skipped. */
    public static function fromCsv(string $contents): self
    {
        $lines = preg_split('/\r\n|\r|\n/', self::withoutBom($contents)) ?: [];
        $codes = [];
        foreach ($lines as $line) {
            preg_match('/[,;\t]/', preg_replace('/"[^"]*"/', '', $line) ?? '', $separator);
            $code = trim((string) (str_getcsv($line, $separator[0] ?? ',', '"', '')[0] ?? ''));
            if ($code === '' || ($codes === [] && in_array(strtolower($code), self::HEADERS, true))) {
                continue;
            }
            $codes[] = $code;
        }

        return new self($codes);
    }

    private static function withoutBom(string $text): string
    {
        return str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
    }
}
