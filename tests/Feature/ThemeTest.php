<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dark_theme_cookie_renders_the_page_dark(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->withUnencryptedCookie('theme', 'dark')
            ->get('/drivers')
            ->assertOk()
            ->assertSee('<html lang="en" class="dark">', false)
            ->assertSee('aria-pressed="true"', false);
    }

    public function test_page_is_light_without_the_cookie(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->get('/drivers')
            ->assertOk()
            ->assertDontSee('class="dark"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('aria-pressed="false"', false);
    }

    public function test_login_page_follows_the_theme_cookie(): void
    {
        $this->withUnencryptedCookie('theme', 'dark')
            ->get('/login')
            ->assertOk()
            ->assertSee('<html lang="id" class="dark">', false);
    }
}
