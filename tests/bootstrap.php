<?php

declare(strict_types=1);

use Nip\Cache\Stores\Repository;
use Nip\Container\Utility\Container;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

require dirname(__DIR__) . '/vendor/autoload.php';

// Model repositories look up the host's cache when they are created.
Container::container()->set('cache.store', new Repository(new ArrayAdapter()));
