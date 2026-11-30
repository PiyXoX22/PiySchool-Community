<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Base abstract controller for all HTTP controllers in PiySchool Community Edition.
 *
 * Provides shared controller capabilities such as Laravel's
 * {@see \Illuminate\Foundation\Auth\Access\AuthorizesRequests} trait, allowing
 * child controllers to call `$this->authorize()` against policies and gates.
 */
abstract class Controller
{
    use AuthorizesRequests;
}
