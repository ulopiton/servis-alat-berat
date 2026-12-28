<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionMatrixTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_matrix_is_hidden_until_a_role_is_selected(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))->get('/permission-matrix')
            ->assertOk()
            ->assertSee(['Super Admin', 'Admin', 'Accounting', 'Pilih role di atas'])
            ->assertDontSee('name="permissions[]"', false);
    }

    public function test_selected_role_shows_only_its_own_matrix(): void
    {
        $response = $this->actingAs($this->userWithRole('super_admin'))->get('/permission-matrix?role=admin')
            ->assertOk()
            ->assertSee(route('permissions.update', 'admin'))
            ->assertDontSee(route('permissions.update', 'accounting'))
            ->assertSee(['Simpan matriks', 'Import', 'Batalkan'])
            ->assertDontSee('Pilih role di atas');

        $this->assertStringContainsString('checked', $this->checkbox($response->getContent(), 'drivers.create'));
        $this->assertStringNotContainsString('checked', $this->checkbox($response->getContent(), 'drivers.import'));
        $this->assertStringContainsString('disabled', $this->checkbox($response->getContent(), 'roles.manage'));
    }

    public function test_unknown_role_returns_404(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));

        $this->get('/permission-matrix?role=manager')->assertNotFound();
        $this->get('/permission-matrix?role[]=admin')->assertNotFound();
    }

    public function test_super_admin_matrix_is_fully_checked_and_locked(): void
    {
        $user = $this->userWithRole('super_admin');
        Role::findByName('super_admin', 'web')->revokePermissionTo('drivers.view');

        $content = $this->actingAs($user)->get('/permission-matrix?role=super_admin')
            ->assertOk()
            ->assertSee('Super Admin selalu memiliki akses penuh')
            ->assertDontSee('Simpan matriks')
            ->getContent();

        preg_match_all('/<input type="checkbox" name="permissions\[\]".*?>/s', $content, $matches);
        $this->assertNotEmpty($matches[0]);
        foreach ($matches[0] as $checkbox) {
            $this->assertMatchesRegularExpression('/\schecked\s.*\sdisabled\s/s', $checkbox);
        }
    }

    public function test_saving_returns_to_the_same_role_and_never_grants_roles_manage(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->put('/permission-matrix/admin', ['permissions' => ['drivers.view', 'drivers.import', 'roles.manage']])
            ->assertRedirect(route('permissions.index', ['role' => 'admin']))
            ->assertSessionHas('success');

        $this->assertEqualsCanonicalizing(['drivers.view', 'drivers.import'], Role::findByName('admin', 'web')->permissions->pluck('name')->all());
    }

    public function test_changing_super_admin_returns_403(): void
    {
        $user = $this->userWithRole('super_admin');
        $before = Role::findByName('super_admin', 'web')->permissions()->count();

        $this->actingAs($user)->put('/permission-matrix/super_admin', ['permissions' => ['drivers.view']])->assertForbidden();

        $this->assertSame($before, Role::findByName('super_admin', 'web')->permissions()->count());
    }

    public function test_admin_cannot_open_the_matrix(): void
    {
        $this->actingAs($this->userWithRole('admin'))->get('/permission-matrix?role=admin')->assertForbidden();
    }

    private function checkbox(string $content, string $permission): string
    {
        $this->assertSame(1, preg_match('/<input type="checkbox" name="permissions\[\]"\s+value="'.preg_quote($permission, '/').'".*?>/s', $content, $matches));

        return str_replace('peer-checked', '', $matches[0]);
    }
}
