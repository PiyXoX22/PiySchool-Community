<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Example unit test suite for verifying that PHPUnit is configured and working properly.
 *
 * Unlike feature tests (which boot the full Laravel framework), unit tests extend
 * PHPUnit's base TestCase directly so they can run fast and test isolated logic
 * without database or HTTP dependencies.
 */
class ExampleTest extends TestCase
{
    /**
     * Verify the most basic assertion to confirm the unit test runner executes properly.
     *
     * @return void
     */
    public function test_that_true_is_true(): void
    {
        // Assert that the boolean value `true` evaluates to true as a sanity check.
        $this->assertTrue(true);
    }
}
