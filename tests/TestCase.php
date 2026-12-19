<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety guard, runs before RefreshDatabase touches any table.
     * Tests must only ever run on the throwaway in-memory test database.
     * If the server's config is cached (config:cache), phpunit.xml is ignored and tests
     * would hit the real database. Use `bash scripts/test.sh` which handles that.
     */
    protected function beforeRefreshingDatabase(): void
    {
        $default = config('database.default');

        if (! app()->environment('testing') || config("database.connections.{$default}.database") !== ':memory:') {
            throw new RuntimeException(
                'Refusing to run: tests are not using the in-memory test database. Run them with: bash scripts/test.sh'
            );
        }
    }
}
