<?php

declare(strict_types=1);

namespace Marktic\Offers\Utility;

use Nip\Http\Request\PsrRequest;
use Symfony\Component\HttpFoundation\Request;

/**
 * With SameSite=None session cookies, another website can post to the host as
 * the signed-in user. Browsers always tell where a POST came from.
 */
final class SameOriginRequest
{
    public static function isPost(Request|PsrRequest $request): bool
    {
        if (!$request->isMethod('POST')) {
            return false;
        }

        $source = $request->headers->get('Origin') ?: $request->headers->get('Referer');
        $parts = is_string($source) ? parse_url($source) : false;
        if (!is_array($parts) || empty($parts['host'])) {
            return false;
        }
        $host = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

        return strcasecmp($host, (string) $request->headers->get('Host')) === 0;
    }
}
