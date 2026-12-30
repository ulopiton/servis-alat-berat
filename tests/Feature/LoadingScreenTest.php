<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LoadingScreenTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_only_the_login_page_has_the_login_loading_screen(): void
    {
        $this->get('/login')->assertOk()->assertSee('data-loading-screen', false)->assertSee('data-login-form', false);

        $this->actingAs($this->userWithRole('super_admin'))->get('/drivers')
            ->assertOk()->assertDontSee('data-loading-screen', false);
    }
}
