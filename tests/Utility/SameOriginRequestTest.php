<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Utility;

use Marktic\Offers\Utility\SameOriginRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class SameOriginRequestTest extends TestCase
{
    #[DataProvider('requests')]
    public function testIsPost(string $method, array $headers, bool $expected): void
    {
        $request = Request::create('https://app.example:8443/offers', $method);
        $request->headers->add($headers);

        self::assertSame($expected, SameOriginRequest::isPost($request));
    }

    public static function requests(): array
    {
        $own = 'https://app.example:8443';

        return [
            'own origin' => ['POST', ['Origin' => $own], true],
            'own referer' => ['POST', ['Referer' => $own . '/offers'], true],
            'get' => ['GET', ['Origin' => $own], false],
            'other site' => ['POST', ['Origin' => 'https://evil.example'], false],
            'other port' => ['POST', ['Origin' => 'https://app.example'], false],
            'origin wins over referer' => ['POST', ['Origin' => 'https://evil.example', 'Referer' => $own], false],
            'hidden origin' => ['POST', ['Origin' => 'null'], false],
            'neither' => ['POST', [], false],
        ];
    }
}
