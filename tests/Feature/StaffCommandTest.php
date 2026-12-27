<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StaffCommandTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function a_confirmed_server_operator_can_assign_an_admin_role_with_an_audit_record(): void
    {
        $member = User::factory()->create(['email' => 'staff-candidate@example.test']);

        $this->artisan('kopa:staff', ['email' => $member->email, 'role' => 'admin'])
            ->expectsConfirmation('Change staff-candidate@example.test to admin?', 'yes')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $member->id, 'role' => 'admin']);
        $this->assertDatabaseHas('moderation_actions', ['member_id' => $member->id, 'action' => 'staff_role_changed']);
    }

    #[Test]
    public function declining_confirmation_preserves_the_member_role(): void
    {
        $member = User::factory()->create(['email' => 'staff-candidate@example.test']);

        $this->artisan('kopa:staff', ['email' => $member->email, 'role' => 'moderator'])
            ->expectsConfirmation('Change staff-candidate@example.test to moderator?', 'no')
            ->assertFailed();

        $this->assertDatabaseHas('users', ['id' => $member->id, 'role' => 'member']);
        $this->assertDatabaseCount('moderation_actions', 0);
    }

    #[Test]
    public function an_unverified_member_cannot_be_granted_staff_access(): void
    {
        $member = User::factory()->unverified()->create();

        $this->artisan('kopa:staff', ['email' => $member->email, 'role' => 'admin'])->assertFailed();

        $this->assertDatabaseHas('users', ['id' => $member->id, 'role' => 'member']);
        $this->assertDatabaseCount('moderation_actions', 0);
    }

    #[Test]
    public function owner_roles_cannot_be_removed_by_the_staff_command(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->artisan('kopa:staff', ['email' => $owner->email, 'role' => 'member'])->assertFailed();

        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'owner']);
        $this->assertDatabaseCount('moderation_actions', 0);
    }

    #[Test]
    public function the_staff_command_rejects_unlisted_roles(): void
    {
        $member = User::factory()->create();

        $this->artisan('kopa:staff', ['email' => $member->email, 'role' => 'owner'])->assertFailed();

        $this->assertDatabaseHas('users', ['id' => $member->id, 'role' => 'member']);
    }
}
