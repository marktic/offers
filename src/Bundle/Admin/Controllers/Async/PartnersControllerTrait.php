<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers\Async;

/**
 * Media upload actions must be mounted only in the host's authenticated admin
 * route stack with CSRF validation enabled. This trait does not add either
 * route layer itself; the consuming controller must implement the fail-closed
 * assertMediaRequestProtected() guard.
 */
trait PartnersControllerTrait
{
    use HasProtectedMediaAsyncTrait;
}
