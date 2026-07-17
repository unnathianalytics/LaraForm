<?php

declare(strict_types=1);

namespace LaraForm\Tests;

use LaraForm\LaraFormServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [LaraFormServiceProvider::class];
    }
}
