<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ToastTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function flashTypes(): array
    {
        return [
            'success' => ['success', 'success'],
            'status' => ['status', 'success'],
            'error' => ['error', 'error'],
            'warning' => ['warning', 'warning'],
            'info' => ['info', 'info'],
        ];
    }

    #[DataProvider('flashTypes')]
    public function test_flash_message_is_passed_to_the_toast_component(string $key, string $type): void
    {
        $content = $this->actingAs($this->userWithRole('super_admin'))
            ->withSession([$key => 'Pesan uji'])
            ->get('/drivers')
            ->assertOk()
            ->getContent();

        $this->assertSame([['type' => $type, 'message' => 'Pesan uji']], $this->toastData($content)['flashes']);
    }

    public function test_flash_message_cannot_break_out_of_the_data_tag(): void
    {
        $message = '</script><img src=x onerror=alert(1)>';

        $content = $this->actingAs($this->userWithRole('super_admin'))
            ->withSession(['success' => $message])
            ->get('/drivers')
            ->assertOk()
            ->assertDontSee($message, false)
            ->getContent();

        $this->assertSame($message, $this->toastData($content)['flashes'][0]['message']);
    }

    public function test_validation_errors_from_a_named_bag_are_grouped_in_one_error_toast(): void
    {
        $content = $this->actingAs($this->userWithRole('super_admin'))
            ->from('/items')
            ->followingRedirects()
            ->post('/items', [])
            ->assertOk()
            ->getContent();

        $flashes = $this->toastData($content)['flashes'];

        $this->assertCount(1, $flashes);
        $this->assertSame('error', $flashes[0]['type']);
        $this->assertCount(3, $flashes[0]['message']);
    }

    public function test_failed_login_shows_an_error_toast(): void
    {
        $content = $this->from('/login')
            ->followingRedirects()
            ->post('/login', ['username' => 'tidak-ada', 'password' => 'salah'])
            ->assertOk()
            ->getContent();

        $this->assertSame('error', $this->toastData($content)['flashes'][0]['type']);
    }

    public function test_component_attributes_configure_the_toasts(): void
    {
        $content = (string) $this->withViewErrors([])
            ->blade('<x-toast-notifications position="top-left" :duration="5000" :max="2" />');

        $this->assertSame(
            ['position' => 'top-left', 'duration' => 5000, 'max' => 2],
            $this->toastData($content)['config'],
        );
    }

    public function test_page_with_a_confirmable_form_includes_the_confirm_dialog(): void
    {
        DB::table('drivers')->insert(['nama_driver' => 'Budi', 'kode_driver' => 'SPR-001', 'is_active' => true]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->get('/drivers')
            ->assertOk()
            ->assertSee('data-confirm=', false)
            ->assertSee('id="confirm-dialog"', false);
    }

    /**
     * @return array{config: array<string, mixed>, flashes: list<array{type: string, message: mixed}>}
     */
    private function toastData(string $content): array
    {
        $this->assertSame(1, preg_match('/<script type="application\/json" data-toast-config>(.*?)<\/script>/s', $content, $matches));

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }
}
