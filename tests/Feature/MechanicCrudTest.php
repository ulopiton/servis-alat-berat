<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MechanicCrudTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('mechanics');
        Schema::dropIfExists('users');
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

        $adminId = DB::table('users')->insertGetId([
            'username' => 'admin',
            'password' => Hash::make('admin-secret'),
            'role' => 'admin',
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');
        $this->actingAs(User::query()->findOrFail($adminId));

        Schema::create('mechanics', function (Blueprint $table): void {
            $table->id('id_mechanic');
            $table->string('mechanic_name')->unique();
            $table->string('mechanic_nik', 16)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function test_mechanic_can_be_created_updated_and_deleted(): void
    {
        $createResponse = $this->followingRedirects()->post(route('mechanics.store'), [
            'mechanic_name' => 'Budi Santoso',
            'mechanic_nik' => '1234567890123456',
        ])->assertOk();
        $createResponse->assertSee('data-reset-on-load="true"', false);
        $createResponse->assertSee('data-reset-to-empty="true"', false);

        $mechanic = DB::table('mechanics')->where('mechanic_name', 'Budi Santoso')->first();
        $this->assertNotNull($mechanic);

        $this->get(route('mechanics.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('1234567890123456')
            ->assertSee('data-original-value="Budi Santoso"', false)
            ->assertSee('data-original-value="1234567890123456"', false);

        $this->put(route('mechanics.update', $mechanic->id_mechanic), [
            'editing_mechanic_id' => $mechanic->id_mechanic,
            'mechanic_name' => 'Budi Santoso',
            'mechanic_nik' => '1234567890123456',
        ])->assertRedirect(route('mechanics.index'));

        $this->put(route('mechanics.update', $mechanic->id_mechanic), [
            'editing_mechanic_id' => $mechanic->id_mechanic,
            'mechanic_name' => 'Budi Santoso Baru',
            'mechanic_nik' => '',
        ])->assertRedirect(route('mechanics.index'));

        $this->assertDatabaseHas('mechanics', [
            'id_mechanic' => $mechanic->id_mechanic,
            'mechanic_name' => 'Budi Santoso Baru',
            'mechanic_nik' => null,
        ]);

        $this->delete(route('mechanics.destroy', $mechanic->id_mechanic))
            ->assertRedirect(route('mechanics.index'));
        $this->assertDatabaseMissing('mechanics', ['id_mechanic' => $mechanic->id_mechanic]);
    }

    public function test_mechanic_name_and_nik_must_be_unique_and_nik_must_have_sixteen_digits(): void
    {
        DB::table('mechanics')->insert([
            'mechanic_name' => 'Budi Santoso',
            'mechanic_nik' => '1234567890123456',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->from(route('mechanics.index'))->post(route('mechanics.store'), [
            'mechanic_name' => 'Budi Santoso',
            'mechanic_nik' => '1234567890123456',
        ])->assertRedirect(route('mechanics.index'))
            ->assertSessionHasErrors(['mechanic_name', 'mechanic_nik']);

        $this->from(route('mechanics.index'))->post(route('mechanics.store'), [
            'mechanic_name' => 'Mekanik Baru',
            'mechanic_nik' => '12345',
        ])->assertRedirect(route('mechanics.index'))
            ->assertSessionHasErrors('mechanic_nik');
    }

    public function test_edit_validation_error_reopens_the_matching_modal(): void
    {
        $mechanicIds = DB::table('mechanics')->insertGetId([
            'mechanic_name' => 'Budi Santoso',
            'mechanic_nik' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_mechanic');
        $otherMechanicId = DB::table('mechanics')->insertGetId([
            'mechanic_name' => 'Siti Aminah',
            'mechanic_nik' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_mechanic');

        $response = $this->followingRedirects()->from(route('mechanics.index'))
            ->put(route('mechanics.update', $mechanicIds), [
                'editing_mechanic_id' => $mechanicIds,
                'mechanic_name' => 'Siti Aminah',
                'mechanic_nik' => '',
            ])->assertOk();

        $this->assertMatchesRegularExpression(
            '/<dialog id="edit-mechanic-modal-'.$mechanicIds.'"[^>]*data-auto-open="true"/s',
            $response->getContent(),
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<dialog id="edit-mechanic-modal-'.$otherMechanicId.'"[^>]*data-auto-open="true"/s',
            $response->getContent(),
        );
        $response->assertSee('data-validation-error', false);
    }

    public function test_mechanic_dialogs_do_not_close_on_backdrop_click(): void
    {
        $this->get(route('mechanics.index'))
            ->assertOk()
            ->assertDontSee('event.target === dialog', false);
    }

    public function test_mechanic_used_by_work_order_cannot_be_deleted(): void
    {
        $mechanicId = DB::table('mechanics')->insertGetId([
            'mechanic_name' => 'Budi Santoso',
            'mechanic_nik' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_mechanic');

        Schema::create('work_orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('mechanic_name');
        });
        DB::table('work_orders')->insert(['mechanic_name' => $mechanicId]);

        $this->delete(route('mechanics.destroy', $mechanicId))
            ->assertRedirect(route('mechanics.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('mechanics', ['id_mechanic' => $mechanicId]);
    }

    public function test_only_admin_can_access_mechanic_management(): void
    {
        $accountingId = DB::table('users')->insertGetId([
            'username' => 'accounting',
            'password' => Hash::make('accounting-secret'),
            'role' => 'accounting',
            'created_by' => 1,
            'updated_by' => 1,
            'posted_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');

        $this->actingAs(User::query()->findOrFail($accountingId))
            ->get(route('mechanics.index'))
            ->assertForbidden();
    }
}
