<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_to_a_working_portal(): void
    {
        $this->get('/')->assertRedirect(route('portal.home'));
        $this->get('/portal')->assertOk()->assertDontSee('fonts.bunny.net');
    }
}
