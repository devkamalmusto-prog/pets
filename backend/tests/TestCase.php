<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Tests run on the same reference data as production. */
    protected bool $seed = true;

    protected $defaultHeaders = ['Accept-Language' => 'ar'];
}
