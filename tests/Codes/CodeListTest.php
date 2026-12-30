<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Codes;

use InvalidArgumentException;
use Marktic\Offers\Codes\CodeList;
use PHPUnit\Framework\TestCase;

final class CodeListTest extends TestCase
{
    public function testReadsPastedText(): void
    {
        $list = CodeList::fromText("ABC-1\r\n ABC-2 , 00123;123\n\nABC-1\tabc-1");

        self::assertSame(['ABC-1', 'ABC-2', '00123', '123', 'abc-1'], $list->codes);
        self::assertSame(1, $list->repeated);
    }

    public function testReadsTheFirstCsvColumnAndSkipsTheHeader(): void
    {
        self::assertSame(
            ['A;1', 'B2'],
            CodeList::fromCsv("\xEF\xBB\xBFCode,Value\n\"A;1\",10\nB2,20\n")->codes,
        );
        self::assertSame(['A1', 'B2'], CodeList::fromCsv("A1;10,5\r\nB2;20,5\r\n")->codes);
    }

    public function testRefusesUnusableCodes(): void
    {
        foreach (["bad\x00code", "bad\xFFcode", str_repeat('A', 192)] as $code) {
            try {
                CodeList::fromText($code);
                self::fail('The code must be refused.');
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }
}
