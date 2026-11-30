<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Default Laravel feature smoke test verifying the root URL responds successfully.
 */
class ExampleTest extends TestCase
{
    /**
     * Verify that a GET request to the application root (`/`) returns HTTP 200.
     *
     * @return void
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        // Request the homepage and assert a successful HTTP 200 status code.
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
