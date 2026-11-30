<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Base test case class inherited by all Feature and Unit tests in PiySchool.
 *
 * Extends Laravel's `BaseTestCase` to provide HTTP testing helpers, database
 * assertions, and application container bootstrapping during PHPUnit runs.
 */
abstract class TestCase extends BaseTestCase
{
    // Shared test helpers or custom assertions can be added here for all test suites.
}
