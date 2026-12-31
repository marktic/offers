<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers\Async;

/**
 * Media upload actions must be mounted only in the host's authenticated admin
 * route stack. By default they accept only POST requests from the host's own
 * pages; override assertMediaRequestProtected() to check more.
 */
trait PartnersControllerTrait
{
    use HasProtectedMediaAsyncTrait;
}
