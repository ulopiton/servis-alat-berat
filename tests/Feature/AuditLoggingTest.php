<?php

namespace Tests\Feature;

use App\Services\AuditLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use Tests\TestCase;

class AuditLoggingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['logging.channels.audit' => ['driver' => 'monolog', 'handler' => TestHandler::class]]);
        Log::forgetChannel('audit');

        Route::middleware('web')->post('/audit-probe', fn (): string => 'ok')->name('audit.probe');
        Route::middleware(['web', 'throttle:import'])->post('/import-probe', fn (): string => 'ok')->name('import.probe');
    }

    /**
     * @return list<LogRecord>
     */
    private function auditRecords(): array
    {
        $handler = Log::channel('audit')->getLogger()->getHandlers()[0];
        $this->assertInstanceOf(TestHandler::class, $handler);

        return $handler->getRecords();
    }

    public function test_responses_carry_a_request_id_and_reuse_a_valid_incoming_one(): void
    {
        $generated = $this->post('/audit-probe')->headers->get('X-Request-Id');
        $this->assertNotEmpty($generated);

        $this->withHeader('X-Request-Id', 'trace-12345678')->post('/audit-probe')
            ->assertHeader('X-Request-Id', 'trace-12345678');

        $replaced = $this->withHeader('X-Request-Id', 'bad id with spaces')->post('/audit-probe')->headers->get('X-Request-Id');
        $this->assertNotSame('bad id with spaces', $replaced);
    }

    public function test_state_changing_requests_are_logged_with_route_status_and_request_id(): void
    {
        $this->withHeader('X-Request-Id', 'trace-abcdef12')->post('/audit-probe')->assertOk();

        $record = collect($this->auditRecords())->first(fn (LogRecord $record): bool => $record->message === 'request.completed');

        $this->assertNotNull($record);
        $this->assertSame('audit.probe', $record->context['entity_id']);
        $this->assertSame(200, $record->context['status']);
        $this->assertSame('success', $record->context['outcome']);
        $this->assertSame('trace-abcdef12', $record->context['request_id']);
    }

    public function test_audit_records_never_include_sensitive_keys(): void
    {
        AuditLog::record('test.event', 'thing', 7, 'success', [
            'password' => 'hunter2',
            'api_token' => 'abc',
            'nik_driver' => '1234567890123456',
            'rows' => 3,
        ]);

        $context = $this->auditRecords()[0]->context;

        $this->assertSame(3, $context['rows']);
        $this->assertSame(7, $context['entity_id']);
        $this->assertArrayNotHasKey('password', $context);
        $this->assertArrayNotHasKey('api_token', $context);
        $this->assertArrayNotHasKey('nik_driver', $context);
    }

    public function test_import_limiter_blocks_the_sixth_request_in_a_minute_and_logs_it(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/import-probe')->assertOk();
        }

        $this->post('/import-probe')->assertStatus(429);

        $throttled = collect($this->auditRecords())->first(fn (LogRecord $record): bool => $record->message === 'rate_limit.exceeded');
        $this->assertNotNull($throttled);
        $this->assertSame('import', $throttled->context['limiter']);
        $this->assertSame('throttled', $throttled->context['outcome']);
    }
}
