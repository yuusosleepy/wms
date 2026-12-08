<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_all_roles_can_access_dashboard(): void
    {
        foreach (['super_admin', 'admin_warehouse', 'supervisor'] as $role) {
            $user = $this->createUserWithRole($role);

            $this->actingAs($user)
                ->get('/')
                ->assertOk();
        }
    }

    public function test_only_super_admin_can_access_user_management(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('users.index'))
            ->assertOk();

        foreach (['admin_warehouse', 'supervisor'] as $role) {
            $user = $this->createUserWithRole($role);

            $this->actingAs($user)
                ->get(route('users.index'))
                ->assertForbidden();
        }
    }

    public function test_guest_cannot_access_user_management(): void
    {
        $this->get(route('users.index'))
            ->assertRedirect('/login');
    }

    public function test_categories_page_hides_action_column_for_supervisor(): void
    {
        Category::create(['name' => 'Elektronik', 'description' => 'Peralatan elektronik']);

        $supervisor = $this->createUserWithRole('supervisor');
        $this->actingAs($supervisor)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertDontSee('<th>Aksi</th>', false);

        foreach (['super_admin', 'admin_warehouse'] as $role) {
            $admin = $this->createUserWithRole($role);
            $this->actingAs($admin)
                ->get(route('categories.index'))
                ->assertOk()
                ->assertSee('<th>Aksi</th>', false);
        }
    }

    public function test_supplier_detail_hides_edit_button_for_supervisor(): void
    {
        $supplier = Supplier::create([
            'code' => 'SUP001',
            'name' => 'PT Jaya Abadi',
            'is_active' => true,
        ]);

        $editUrl = route('suppliers.edit', $supplier);

        $supervisor = $this->createUserWithRole('supervisor');
        $this->actingAs($supervisor)
            ->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertDontSee($editUrl, false);

        foreach (['super_admin', 'admin_warehouse'] as $role) {
            $admin = $this->createUserWithRole($role);
            $this->actingAs($admin)
                ->get(route('suppliers.show', $supplier))
                ->assertOk()
                ->assertSee($editUrl, false);
        }
    }
}