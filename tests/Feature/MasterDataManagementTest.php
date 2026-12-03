<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_hrd_can_manage_divisions_and_view_all_positions(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd']);
        $division = Division::create(['name' => 'Veterinary Medicine']);
        Position::create([
            'division_id' => $division->id,
            'name' => 'Veterinarian',
            'description' => 'Provides veterinary care',
        ]);

        $this->actingAs($hrd)
            ->get(route('divisions.index'))
            ->assertOk()
            ->assertSee('Veterinary Medicine');

        $this->post(route('divisions.store'), [
            'name' => 'Surgery & ICU',
            'description' => 'Clinical services',
        ])->assertRedirect(route('divisions.index'));

        $createdDivision = Division::query()->where('name', 'Surgery & ICU')->firstOrFail();
        $this->put(route('divisions.update', $createdDivision), [
            'name' => 'Surgery and ICU',
            'description' => 'Updated clinical services',
        ])->assertRedirect(route('divisions.index'));
        $this->assertDatabaseHas('divisions', [
            'id' => $createdDivision->id,
            'name' => 'Surgery and ICU',
        ]);

        $this->get(route('hrd.positions.index'))
            ->assertOk()
            ->assertSee('Veterinarian');

        $this->delete(route('divisions.destroy', $createdDivision))
            ->assertRedirect(route('divisions.index'));
        $this->assertSoftDeleted('divisions', ['id' => $createdDivision->id]);
    }

    public function test_division_manager_can_manage_own_positions_only(): void
    {
        $ownDivision = Division::create(['name' => 'Veterinary Medicine']);
        $otherDivision = Division::create(['name' => 'Grooming & Care']);

        $otherPosition = Position::create([
            'division_id' => $otherDivision->id,
            'name' => 'Lead Groomer',
        ]);

        $manager = User::factory()->create([
            'role' => 'division_manager',
            'division_id' => $ownDivision->id,
        ]);

        // Manager creates a position; even if another division_id is sent, it binds to own division.
        $this->actingAs($manager)
            ->post(route('positions.store'), [
                'division_id' => $otherDivision->id,
                'name' => 'Veterinarian',
                'description' => 'Provides veterinary care',
            ])->assertRedirect(route('positions.index'));

        $position = Position::query()->where('name', 'Veterinarian')->firstOrFail();
        $this->assertSame($ownDivision->id, $position->division_id);

        // Index shows own division positions only, not other division positions.
        $this->get(route('positions.index'))
            ->assertOk()
            ->assertSee('Veterinarian')
            ->assertDontSee('Lead Groomer');

        // Manager can edit and update own division position.
        $this->get(route('positions.edit', $position))->assertOk();
        $this->put(route('positions.update', $position), [
            'name' => 'Senior Veterinarian',
            'description' => 'Provides specialist veterinary care',
        ])->assertRedirect(route('positions.index'));

        $this->assertDatabaseHas('positions', [
            'id' => $position->id,
            'division_id' => $ownDivision->id,
            'name' => 'Senior Veterinarian',
        ]);

        // Manager cannot edit, update, or delete other division's position.
        $this->get(route('positions.edit', $otherPosition))->assertForbidden();
        $this->put(route('positions.update', $otherPosition), [
            'name' => 'Hacked Groomer',
        ])->assertForbidden();
        $this->delete(route('positions.destroy', $otherPosition))->assertForbidden();

        // Manager can delete own division position.
        $this->delete(route('positions.destroy', $position))
            ->assertRedirect(route('positions.index'));
        $this->assertSoftDeleted('positions', ['id' => $position->id]);
    }

    public function test_non_authorized_roles_cannot_manage_divisions_or_positions(): void
    {
        $applicant = User::factory()->create(['role' => 'applicant']);
        $hrd = User::factory()->create(['role' => 'hrd']);
        $manager = User::factory()->create([
            'role' => 'division_manager',
            'division_id' => Division::create(['name' => 'Clinic Operations'])->id,
        ]);

        foreach ([$applicant, $manager] as $user) {
            $this->actingAs($user)
                ->get(route('divisions.index'))
                ->assertForbidden();
        }

        foreach ([$applicant, $hrd] as $user) {
            $this->actingAs($user)
                ->post(route('positions.store'), [
                    'name' => 'Unauthorized position',
                ])->assertForbidden();
        }
    }

    public function test_deleted_division_name_can_be_reused_and_deleted_position_name_remains_reserved(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd']);
        $division = Division::create(['name' => 'Reusable Division']);
        $division->delete();

        $this->actingAs($hrd)
            ->post(route('divisions.store'), [
                'name' => 'Reusable Division',
                'description' => 'Restored description',
            ])
            ->assertRedirect(route('divisions.index'));

        $this->assertDatabaseHas('divisions', [
            'id' => $division->id,
            'name' => 'Reusable Division',
            'description' => 'Restored description',
            'deleted_at' => null,
        ]);

        $activeDivision = Division::create(['name' => 'Active Division']);
        $manager = User::factory()->create([
            'role' => 'division_manager',
            'division_id' => $activeDivision->id,
        ]);
        $position = Position::create([
            'division_id' => $activeDivision->id,
            'name' => 'Reserved Position',
        ]);
        $position->delete();

        $this->actingAs($manager)
            ->post(route('positions.store'), [
                'name' => 'Reserved Position',
            ])->assertSessionHasErrors('name');
    }

    public function test_division_with_active_users_or_positions_cannot_be_deleted(): void
    {
        $division = Division::create(['name' => 'Veterinary Medicine']);
        $hrd = User::factory()->create(['role' => 'hrd']);
        Position::create([
            'division_id' => $division->id,
            'name' => 'Veterinarian',
        ]);

        $this->actingAs($hrd)
            ->delete(route('divisions.destroy', $division))
            ->assertSessionHasErrors('division');

        $this->assertNotSoftDeleted('divisions', ['id' => $division->id]);
    }
}
