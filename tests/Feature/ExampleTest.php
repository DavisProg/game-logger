<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_redirect_when_guest(): void
    {
        $response = $this->get('/');

        $response->assertStatus(302);
        $response->assertRedirect('/register');
    }
}
