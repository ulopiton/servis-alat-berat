<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['/drivers', 'dropdown-master', 'Sopir'])]
    #[TestWith(['/work-orders', 'dropdown-transaksi', 'Work Order'])]
    #[TestWith(['/reports/stock-movements', 'dropdown-report', 'Pergerakan Suku Cadang'])]
    public function test_only_the_group_of_the_current_page_is_open(string $url, string $group, string $label): void
    {
        $sidebar = $this->sidebar('super_admin', $url);

        preg_match_all('/aria-expanded="true" aria-controls="([^"]+)"/', $sidebar, $open);
        $this->assertSame([$group], $open[1]);

        preg_match_all('/aria-current="page".*?<\/svg>\s*(.*?)\s*<\/a>/s', $sidebar, $active);
        $this->assertSame([$label], $active[1]);
    }

    public function test_group_without_permitted_menu_is_hidden(): void
    {
        $this->assertStringContainsString('Permission Matrix', $this->sidebar('super_admin', '/dashboard'));
        $this->assertStringNotContainsString('dropdown-setting', $this->sidebar('admin', '/dashboard'));
    }

    private function sidebar(string $role, string $url): string
    {
        $content = $this->actingAs($this->userWithRole($role))->get($url)->assertOk()->getContent();
        preg_match('/<aside id="drawer-navigation".*?<\/aside>/s', $content, $match);

        return $match[0];
    }
}
