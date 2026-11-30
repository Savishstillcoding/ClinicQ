<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety net: RefreshDatabase wipes every table. Refuse to run unless we are
     * connected to a database whose name ends in "_test", so a config mistake can
     * never erase your real data.
     */
    protected function beforeRefreshingDatabase()
    {
        $database = config('database.connections.'.config('database.default').'.database');

        if (! str_ends_with((string) $database, '_test')) {
            $this->fail("Refusing to run tests against database [{$database}]. Expected a name ending in _test.");
        }
    }
}
