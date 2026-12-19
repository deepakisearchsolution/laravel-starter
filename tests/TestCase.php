<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.api_key' => 'test-api-key',
            'app.api_key_required' => true,
            'app.api_key_allow_query' => true,
        ]);
        $this->withHeader('X-API-KEY', 'test-api-key');
    }
}
