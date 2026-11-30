<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Default Laravel feature smoke test verifying the root URL redirects cleanly to login.
 */
class ExampleTest extends TestCase
{
    /**
     * Verify that a GET request to the application root (`/`) redirects directly to the login portal.
     *
     * @return void
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        // Request the root URL as a guest and confirm it redirects directly to /login.
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }
}
