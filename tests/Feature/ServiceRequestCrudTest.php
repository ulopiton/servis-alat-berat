<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceRequestCrudTest extends TestCase
{
    protected int $adminId;

    protected int $accountingId;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        foreach ([
            'service_request_jobs',
            'service_request_items',
            'attachments',
            'approval',
            'work_orders',
            'service_requests',
            'items',
            'vehicles',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->id('id_user');
            $table->string('username', 20)->unique();
            $table->string('password');
            $table->string('role');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by');
            $table->unsignedBigInteger('posted_by');
            $table->timestamps();
        });

        $this->adminId = $this->createUser('admin', 'admin');
        $this->accountingId = $this->createUser('accounting', 'accounting');
        $this->actingAs(User::query()->findOrFail($this->adminId));

        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id('id_vehicle');
            $table->string('plat_kendaraan', 11)->unique();
            $table->string('nomor_body', 11)->unique();
            $table->string('merek_kendaraan');
            $table->string('owner_kendaraan');
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table): void {
            $table->string('code_item', 20)->primary();
            $table->string('nama_item');
            $table->string('kategori_item');
            $table->string('satuan_item');
            $table->boolean('is_serialized')->default(false);
            $table->integer('stock');
            $table->integer('reserved_stock')->default(0);
            $table->timestamps();
        });

        Schema::create('service_requests', function (Blueprint $table): void {
            $table->string('request_number', 20)->primary();
            $table->string('parent_request_number', 20)->nullable();
            $table->unsignedBigInteger('id_vehicle');
            $table->string('servis_request_status')->default('draft');
            $table->string('servis_status')->default('proses');
            $table->text('note');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('posted_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
        });

        Schema::create('service_request_items', function (Blueprint $table): void {
            $table->id('id_sri');
            $table->string('request_number', 20);
            $table->string('item_code', 20);
            $table->string('serial_number', 30)->nullable();
            $table->integer('jumlah_request');
            $table->integer('jumlah_pakai')->default(0);
            $table->integer('jumlah_kembali')->default(0);
        });

        Schema::create('attachments', function (Blueprint $table): void {
            $table->id();
            $table->string('request_number', 20);
            $table->string('file_path')->nullable();
        });

        Schema::create('approval', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('accounting_id');
            $table->string('request_number', 20);
            $table->string('approval_decision');
            $table->text('alasan')->nullable();
            $table->timestamp('decided_at');
        });

        Schema::create('work_orders', function (Blueprint $table): void {
            $table->string('wo_number', 20)->primary();
            $table->string('request_number', 20)->unique();
        });

        $migration = require base_path('database/migrations/2026_11_12_140000_extend_service_requests_for_crud.php');
        $migration->up();

        DB::table('vehicles')->insert([
            [
                'id_vehicle' => 1,
                'plat_kendaraan' => 'B 1234 CD',
                'nomor_body' => 'BODY-001',
                'merek_kendaraan' => 'Toyota Hilux',
                'owner_kendaraan' => 'Operasional',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_vehicle' => 2,
                'plat_kendaraan' => 'B 5678 EF',
                'nomor_body' => 'BODY-002',
                'merek_kendaraan' => 'Mitsubishi L300',
                'owner_kendaraan' => 'Logistik',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        DB::table('items')->insert([
            [
                'code_item' => 'SP-001',
                'nama_item' => 'Filter oli',
                'kategori_item' => 'Filter',
                'satuan_item' => 'pcs',
                'stock' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code_item' => 'SP-002',
                'nama_item' => 'Oli mesin',
                'kategori_item' => 'Pelumas',
                'satuan_item' => 'liter',
                'stock' => 20,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function test_admin_can_create_update_view_and_delete_service_request_with_attachments(): void
    {
        Storage::fake('local');
        $response = $this->post(route('pengajuan.store'), [
            'id_vehicle' => 1,
            'department' => 'Operasional',
            'complaint' => 'Servis berkala',
            'last_km' => 45200,
            'note' => 'Periksa rem juga.',
            'request_action' => 'draft',
            'jobs' => ['Ganti oli', 'Periksa rem'],
            'items' => [['code_item' => 'SP-001', 'qty' => 2]],
            'attachments' => [UploadedFile::fake()->create('foto.pdf', 20, 'application/pdf')],
        ])->assertRedirect();

        $serviceRequest = DB::table('service_requests')->first();
        $this->assertNotNull($serviceRequest);
        $this->assertMatchesRegularExpression('/^SRV-\d{6}-[A-Z0-9]{9}$/', $serviceRequest->request_number);
        $this->assertSame('draft', $serviceRequest->servis_request_status);
        $this->assertSame(2, DB::table('service_request_jobs')->where('request_number', $serviceRequest->request_number)->count());
        $this->assertDatabaseHas('service_request_items', [
            'request_number' => $serviceRequest->request_number,
            'item_code' => 'SP-001',
            'jumlah_request' => 2,
        ]);
        $attachment = DB::table('attachments')->where('request_number', $serviceRequest->request_number)->first();
        $this->assertNotNull($attachment);
        Storage::disk('local')->assertExists($attachment->file_path);

        $this->get(route('pengajuan'))->assertOk()
            ->assertSee($serviceRequest->request_number)
            ->assertSee('B 1234 CD');
        $this->get(route('pengajuan.show', $serviceRequest->request_number))
            ->assertOk()
            ->assertSee('Servis berkala')
            ->assertSee('Ganti oli')
            ->assertSee('data-modal-open="edit-service-request-modal"', false)
            ->assertSee('id="edit-service-request-modal"', false)
            ->assertDontSee('event.target === editServiceRequestModal', false);
        $this->get(route('pengajuan.edit', $serviceRequest->request_number))->assertOk();

        $this->put(route('pengajuan.update', $serviceRequest->request_number), [
            'id_vehicle' => 2,
            'department' => 'Logistik',
            'complaint' => 'Ganti filter',
            'last_km' => 50000,
            'note' => '',
            'request_action' => 'submit',
            'jobs' => ['Ganti filter oli'],
            'items' => [['code_item' => 'SP-002', 'qty' => 3]],
            'attachments_to_delete' => [$attachment->id],
            'attachments' => [UploadedFile::fake()->create('bukti.png', 20, 'image/png')],
        ])->assertRedirect(route('pengajuan.show', $serviceRequest->request_number));

        $this->assertDatabaseHas('service_requests', [
            'request_number' => $serviceRequest->request_number,
            'id_vehicle' => 2,
            'department' => 'Logistik',
            'servis_request_status' => 'diajukan',
            'posted_by' => $this->adminId,
        ]);
        $this->assertDatabaseHas('service_request_jobs', [
            'request_number' => $serviceRequest->request_number,
            'job_description' => 'Ganti filter oli',
        ]);
        $this->assertDatabaseHas('service_request_items', [
            'request_number' => $serviceRequest->request_number,
            'item_code' => 'SP-002',
            'jumlah_request' => 3,
        ]);
        Storage::disk('local')->assertMissing($attachment->file_path);
        $newAttachment = DB::table('attachments')->where('request_number', $serviceRequest->request_number)->first();
        $this->assertNotNull($newAttachment);
        Storage::disk('local')->assertExists($newAttachment->file_path);
        $this->get(route('pengajuan.attachments.download', [$serviceRequest->request_number, $newAttachment->id]))
            ->assertOk();

        $this->actingAs(User::query()->findOrFail($this->accountingId))
            ->post(route('pengajuan.decide', $serviceRequest->request_number), [
                'approval_decision' => 'approved',
                'alasan' => 'Kebutuhan servis disetujui.',
            ])->assertRedirect(route('pengajuan.show', $serviceRequest->request_number));
        $this->assertDatabaseHas('service_requests', [
            'request_number' => $serviceRequest->request_number,
            'servis_request_status' => 'diterima',
        ]);

        $this->actingAs(User::query()->findOrFail($this->adminId))
            ->from(route('pengajuan.show', $serviceRequest->request_number))
            ->delete(route('pengajuan.destroy', $serviceRequest->request_number))
            ->assertSessionHasErrors('service_request');
    }

    public function test_edit_validation_error_reopens_the_draft_modal(): void
    {
        $requestNumber = $this->createRequest('draft');

        $response = $this->followingRedirects()->from(route('pengajuan.show', $requestNumber))
            ->put(route('pengajuan.update', $requestNumber), [
                'editing_service_request_id' => $requestNumber,
                'id_vehicle' => '',
                'department' => '',
                'complaint' => '',
                'request_action' => 'draft',
            ])->assertOk();

        $this->assertMatchesRegularExpression(
            '/<dialog id="edit-service-request-modal"[^>]*data-auto-open="true"/s',
            $response->getContent(),
        );
    }

    public function test_submitted_request_cannot_be_edited_or_show_the_edit_modal(): void
    {
        $requestNumber = $this->createRequest('diajukan');

        $this->get(route('pengajuan.show', $requestNumber))
            ->assertOk()
            ->assertDontSee('data-modal-open="edit-service-request-modal"', false);

        $this->put(route('pengajuan.update', $requestNumber), [])
            ->assertForbidden();
    }

    public function test_accounting_can_review_submitted_requests_but_cannot_manage_them(): void
    {
        $requestNumber = $this->createRequest('diajukan');

        $this->actingAs(User::query()->findOrFail($this->accountingId))
            ->get(route('pengajuan'))
            ->assertOk()
            ->assertSee($requestNumber)
            ->assertSee('Tinjau');
        $this->get(route('pengajuan.create'))->assertForbidden();
        $this->get(route('pengajuan.show', $requestNumber))
            ->assertOk()
            ->assertSee('Keputusan Accounting');
        $this->post(route('pengajuan.decide', $requestNumber), [
            'approval_decision' => 'rejected',
            'alasan' => 'Perlu rincian tambahan.',
        ])->assertRedirect(route('pengajuan.show', $requestNumber));

        $this->assertDatabaseHas('approval', [
            'accounting_id' => $this->accountingId,
            'request_number' => $requestNumber,
            'approval_decision' => 'rejected',
            'alasan' => 'Perlu rincian tambahan.',
        ]);
        $this->assertDatabaseHas('service_requests', [
            'request_number' => $requestNumber,
            'servis_request_status' => 'ditolak',
        ]);
    }

    public function test_accounting_can_submit_a_decision_without_a_reason(): void
    {
        $requestNumber = $this->createRequest('diajukan');

        $this->actingAs(User::query()->findOrFail($this->accountingId))
            ->post(route('pengajuan.decide', $requestNumber), [
                'approval_decision' => 'approved',
            ])->assertRedirect(route('pengajuan.show', $requestNumber));

        $this->assertDatabaseHas('approval', [
            'accounting_id' => $this->accountingId,
            'request_number' => $requestNumber,
            'approval_decision' => 'approved',
            'alasan' => null,
        ]);
    }

    public function test_it_support_can_manage_requests_and_make_accounting_decisions(): void
    {
        $requestNumber = $this->createRequest('diajukan');
        $draftRequestNumber = $this->createRequest('draft');
        $itSupportId = $this->createUser('it-support', 'it_support');

        $this->actingAs(User::query()->findOrFail($itSupportId))
            ->get(route('pengajuan.create'))
            ->assertOk();
        $this->get(route('pengajuan.show', $requestNumber))
            ->assertOk()
            ->assertSee('Keputusan Accounting');
        $this->get(route('pengajuan.show', $draftRequestNumber))
            ->assertOk()
            ->assertSee('Edit');
        $this->post(route('pengajuan.decide', $requestNumber), [
            'approval_decision' => 'approved',
            'alasan' => 'Disetujui oleh IT Support.',
        ])->assertRedirect(route('pengajuan.show', $requestNumber));

        $this->assertDatabaseHas('approval', [
            'accounting_id' => $itSupportId,
            'request_number' => $requestNumber,
            'approval_decision' => 'approved',
        ]);
        $this->assertDatabaseHas('service_requests', [
            'request_number' => $requestNumber,
            'servis_request_status' => 'diterima',
        ]);
    }

    public function test_admin_can_delete_a_draft_and_its_private_attachments(): void
    {
        Storage::fake('local');
        $requestNumber = $this->createRequest('draft');
        $path = UploadedFile::fake()->create('draft.pdf', 10, 'application/pdf')
            ->store('service-requests/'.$requestNumber, 'local');
        DB::table('attachments')->insert([
            'request_number' => $requestNumber,
            'file_path' => $path,
            'file_name' => 'draft.pdf',
        ]);
        DB::table('service_request_jobs')->insert([
            'request_number' => $requestNumber,
            'job_description' => 'Periksa kendaraan',
        ]);
        DB::table('service_request_items')->insert([
            'request_number' => $requestNumber,
            'item_code' => 'SP-001',
            'jumlah_request' => 1,
        ]);

        $this->delete(route('pengajuan.destroy', $requestNumber))
            ->assertRedirect(route('pengajuan'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('service_requests', ['request_number' => $requestNumber]);
        $this->assertDatabaseMissing('service_request_jobs', ['request_number' => $requestNumber]);
        $this->assertDatabaseMissing('service_request_items', ['request_number' => $requestNumber]);
        $this->assertDatabaseMissing('attachments', ['request_number' => $requestNumber]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_request_validation_and_workflow_transitions_are_enforced(): void
    {
        $this->from(route('pengajuan.create'))->post(route('pengajuan.store'), [
            'id_vehicle' => 999,
            'department' => '',
            'complaint' => '',
            'last_km' => -1,
            'request_action' => 'unexpected',
            'items' => [['code_item' => 'UNKNOWN', 'qty' => 0]],
        ])->assertRedirect(route('pengajuan.create'))
            ->assertSessionHasErrors(['id_vehicle', 'department', 'complaint', 'last_km', 'request_action', 'items.0.code_item', 'items.0.qty']);

        $requestNumber = $this->createRequest('draft');
        $this->actingAs(User::query()->findOrFail($this->accountingId))
            ->post(route('pengajuan.decide', $requestNumber), [
                'approval_decision' => 'approved',
                'alasan' => 'Tidak boleh menyetujui draft.',
            ])->assertSessionHasErrors('approval_decision');
        $this->assertDatabaseMissing('approval', ['request_number' => $requestNumber]);
    }

    private function createUser(string $username, string $role): int
    {
        return DB::table('users')->insertGetId([
            'username' => $username,
            'password' => Hash::make($username.'-secret'),
            'role' => $role,
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');
    }

    private function createRequest(string $status): string
    {
        $requestNumber = 'SRV-TEST-'.strtoupper(substr(md5((string) microtime(true)), 0, 6));
        DB::table('service_requests')->insert([
            'request_number' => $requestNumber,
            'parent_request_number' => null,
            'id_vehicle' => 1,
            'department' => 'Operasional',
            'complaint' => 'Servis berkala',
            'last_km' => 1000,
            'servis_request_status' => $status,
            'servis_status' => 'proses',
            'note' => '',
            'created_by' => $this->adminId,
            'posted_by' => $status === 'diajukan' ? $this->adminId : null,
            'updated_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $requestNumber;
    }
}
