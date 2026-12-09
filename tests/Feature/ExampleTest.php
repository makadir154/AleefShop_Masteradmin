<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_public_homepage_returns_not_found_without_landing_page_configuration(): void
    {
        // The CI database intentionally contains schema but no tenant/business
        // configuration. HomeController correctly returns 404 until a landing
        // page is configured.
        $this->get('/')->assertNotFound();
    }
}
