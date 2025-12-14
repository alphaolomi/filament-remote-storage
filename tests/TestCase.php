<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Setup test environment
        $this->artisan('migrate:fresh');
    }

    protected function actingAsAdmin()
    {
        /** @var \App\Models\User $admin */
        $admin = \App\Models\User::factory()->create([
            'email' => 'admin@test.com',
        ]);

        return $this->actingAs($admin);
    }
}
