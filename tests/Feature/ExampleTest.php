<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Página de inicio deshabilitada.
     */
    public function test_home_is_not_available(): void
    {
        $response = $this->get('/');

        $response->assertNotFound();
    }
}
