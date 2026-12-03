<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HrdUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_hrd_can_create_hrd_and_division_manager_accounts(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd']);
        $division = Division::create(['name' => 'Medis Veteriner']);

        $this->actingAs($hrd)
            ->post(route('hrd.users.store'), [
                'name' => 'HRD Baru',
                'email' => 'hrd.baru@pawcareer.test',
                'role' => 'hrd',
                'division_id' => $division->id,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertRedirect(route('hrd.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'hrd.baru@pawcareer.test',
            'role' => 'hrd',
            'division_id' => null,
            'is_active' => true,
        ]);

        $this->post(route('hrd.users.store'), [
            'name' => 'Manajer Medis',
            'email' => 'manajer.medis@pawcareer.test',
            'role' => 'division_manager',
            'division_id' => $division->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('hrd.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'manajer.medis@pawcareer.test',
            'role' => 'division_manager',
            'division_id' => $division->id,
            'is_active' => true,
        ]);
    }

    public function test_hrd_can_update_manager_division_and_reset_password(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd']);
        $divA = Division::create(['name' => 'Divisi A']);
        $divB = Division::create(['name' => 'Divisi B']);

        $manager = User::factory()->create([
            'role' => 'division_manager',
            'division_id' => $divA->id,
        ]);

        $this->actingAs($hrd)
            ->put(route('hrd.users.update', $manager), [
                'name' => 'Manajer Pindah Divisi',
                'email' => $manager->email,
                'role' => 'division_manager',
                'division_id' => $divB->id,
            ])->assertRedirect(route('hrd.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $manager->id,
            'name' => 'Manajer Pindah Divisi',
            'division_id' => $divB->id,
        ]);

        $this->patch(route('hrd.users.reset-password', $manager), [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect(route('hrd.users.index'));

        $this->assertTrue(Hash::check('newpassword123', $manager->fresh()->password));
    }

    public function test_hrd_can_deactivate_user_and_deactivated_user_cannot_login(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd']);
        $division = Division::create(['name' => 'Operasional']);
        $manager = User::factory()->create([
            'role' => 'division_manager',
            'division_id' => $division->id,
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);

        $this->actingAs($hrd)
            ->patch(route('hrd.users.toggle-status', $manager))
            ->assertRedirect(route('hrd.users.index'));

        $this->assertFalse($manager->fresh()->is_active);

        $this->post('/logout');

        $this->post('/login', [
            'email' => $manager->email,
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($hrd)
            ->patch(route('hrd.users.toggle-status', $manager))
            ->assertRedirect(route('hrd.users.index'));

        $this->assertTrue($manager->fresh()->is_active);
    }

    public function test_hrd_cannot_deactivate_self_or_manage_applicant(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd']);
        $applicant = User::factory()->create(['role' => 'applicant']);

        $this->actingAs($hrd)
            ->patch(route('hrd.users.toggle-status', $hrd))
            ->assertSessionHasErrors('user');

        $this->get(route('hrd.users.edit', $applicant))->assertForbidden();
        $this->patch(route('hrd.users.toggle-status', $applicant))->assertForbidden();
    }

    public function test_non_hrd_cannot_access_internal_user_management(): void
    {
        $division = Division::create(['name' => 'Grooming']);
        $manager = User::factory()->create([
            'role' => 'division_manager',
            'division_id' => $division->id,
        ]);
        $applicant = User::factory()->create(['role' => 'applicant']);

        foreach ([$manager, $applicant] as $user) {
            $this->actingAs($user)->get(route('hrd.users.index'))->assertForbidden();
            $this->actingAs($user)->post(route('hrd.users.store'), [])->assertForbidden();
        }
    }
}
