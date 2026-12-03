<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * In tests the "radius" connection is the default in-memory sqlite
     * connection itself, so RADIUS and app tables share one throwaway database.
     * (Done here, not in beforeRefreshingDatabase: the RefreshDatabase trait's own hook would shadow it.)
     */
    protected function refreshApplication()
    {
        parent::refreshApplication();

        // Tenant::current() is static; never let one test's tenant leak into the next.
        \App\Models\Tenant::setCurrent(null);

        $db = $this->app['db'];
        $db->extend('radius', fn () => $db->connection());
    }
}
