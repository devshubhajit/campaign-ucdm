<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficeLoginStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_status_can_be_updated_via_ajax(): void
    {
        $admin = User::factory()->create();
        $officeUser = User::factory()->create(['status' => 'active']);

        $response = $this->actingAs($admin)
            ->patchJson(route('office-logins.status', $officeUser), [
                'status' => 'inactive',
            ]);

        $response->assertOk()
            ->assertJsonPath('status', 'inactive')
            ->assertJsonPath('status_label', 'Inactive');

        $this->assertDatabaseHas('users', [
            'id' => $officeUser->id,
            'status' => 'inactive',
        ]);
    }

    public function test_user_cannot_change_their_own_status(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->patchJson(route('office-logins.status', $admin), [
                'status' => 'inactive',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You cannot change the status of your own account.');

        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_super_admin_status_cannot_be_changed(): void
    {
        $admin = User::factory()->create();
        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('office-logins.status', $superAdmin), [
                'status' => 'inactive',
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'The Super Admin status cannot be changed.');

        $this->assertSame('active', $superAdmin->fresh()->status);
    }
}
