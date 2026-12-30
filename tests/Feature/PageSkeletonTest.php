<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PageSkeletonTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_skeleton_is_rendered_hidden_next_to_the_page_content(): void
    {
        $content = $this->page('/drivers');

        $this->assertSame(1, substr_count($content, 'data-page-content'));
        $this->assertStringContainsString('<div data-page-skeleton hidden', $content);
        $this->assertStringContainsString('<div data-skeleton-default hidden', $content);
    }

    public function test_each_page_matches_at_most_one_skeleton_shape(): void
    {
        preg_match_all('/data-skeleton-pattern="([^"]+)"/', $this->page('/drivers'), $patterns);
        $shapes = ['dashboard', 'form', 'detail', 'approval', 'permission'];
        $this->assertCount(count($shapes), $patterns[1]);

        $expected = [
            'dashboard' => [route('dashboard', absolute: false)],
            'form' => [
                route('users.create', absolute: false), route('users.edit', 1, false),
                route('vehicles.create', absolute: false), route('vehicles.edit', 1, false),
                route('pengajuan.create', absolute: false), route('pengajuan.edit', 1, false),
                route('items.edit', 'ABC-01', false),
            ],
            'detail' => [route('pengajuan.show', 1, false), route('reports.detail', ['work-orders', 'WO-1'], false)],
            'approval' => [route('approvals.index', absolute: false)],
            'permission' => [route('permissions.index', absolute: false)],
            'table' => [
                route('users.index', absolute: false), route('pengajuan', absolute: false),
                route('reports.show', 'work-orders', false), route('mechanics.edit', 1, false),
            ],
        ];

        foreach ($expected as $shape => $paths) {
            foreach ($paths as $path) {
                $matched = array_values(array_filter($shapes, fn (int $i) => preg_match("#{$patterns[1][$i]}#", $path), ARRAY_FILTER_USE_KEY));

                $this->assertSame($shape === 'table' ? [] : [$shape], $matched, $path);
            }
        }
    }

    public function test_export_links_do_not_trigger_the_skeleton(): void
    {
        preg_match_all('/<a [^>]*\/export\/[^>]*>/', $this->page('/reports/work-orders'), $links);

        $this->assertCount(3, $links[0]);
        foreach ($links[0] as $link) {
            $this->assertStringContainsString('data-no-skeleton', $link);
        }
    }

    private function page(string $url): string
    {
        return $this->actingAs($this->userWithRole('super_admin'))->get($url)->assertOk()->getContent();
    }
}
