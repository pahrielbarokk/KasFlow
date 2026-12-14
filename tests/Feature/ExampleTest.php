<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Memastikan pengunjung yang belum login diarahkan ke halaman login.
     *
     * @return void
     */
    public function test_guest_is_redirected_to_login()
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
