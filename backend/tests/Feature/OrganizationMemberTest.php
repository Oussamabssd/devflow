<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationMemberTest extends TestCase
{
    use RefreshDatabase;

    private function createOrganizationWithOwner(User $owner): Organization
    {
        $organization = Organization::create([
            'name' => 'Test Organization',
            'slug' => 'test-organization',
        ]);

        $organization->memberships()->create([
            'user_id' => $owner->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        return $organization;
    }

    private function addMember(
        Organization $organization,
        User $user,
        string $role = 'member'
    ): void {
        $organization->memberships()->create([
            'user_id' => $user->id,
            'role' => $role,
            'joined_at' => now(),
        ]);
    }

    // ---------------------------------------------------------
    // LIST MEMBERS
    // ---------------------------------------------------------

    public function test_owner_can_list_organization_members(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $member);

        $this->actingAs($owner, 'web')
            ->getJson("/api/organizations/{$organization->id}/members")
            ->assertOk()
            ->assertJsonCount(2, 'members')
            ->assertJsonFragment([
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'role' => 'member',
            ]);
    }

    public function test_admin_can_list_organization_members(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $admin, 'admin');

        $this->actingAs($admin, 'web')
            ->getJson("/api/organizations/{$organization->id}/members")
            ->assertOk()
            ->assertJsonCount(2, 'members');
    }

    public function test_member_can_list_organization_members(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $member);

        $this->actingAs($member, 'web')
            ->getJson("/api/organizations/{$organization->id}/members")
            ->assertOk()
            ->assertJsonCount(2, 'members');
    }

    public function test_guest_cannot_list_organization_members(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganizationWithOwner($owner);

        $this->getJson("/api/organizations/{$organization->id}/members")
            ->assertUnauthorized();
    }

    public function test_non_member_cannot_list_organization_members(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);

        $this->actingAs($otherUser, 'web')
            ->getJson("/api/organizations/{$organization->id}/members")
            ->assertForbidden();
    }

    // ---------------------------------------------------------
    // ADD MEMBERS
    // ---------------------------------------------------------

    public function test_owner_can_add_existing_user(): void
    {
        $owner = User::factory()->create();
        $newUser = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);

        $this->actingAs($owner, 'web')
            ->postJson("/api/organizations/{$organization->id}/members", [
                'user_id' => $newUser->id,
            ])
            ->assertCreated()
            ->assertJsonPath('member.id', $newUser->id)
            ->assertJsonPath('member.role', 'member');

        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $newUser->id,
            'role' => 'member',
        ]);
    }

    public function test_admin_can_add_existing_user(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $newUser = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $admin, 'admin');

        $this->actingAs($admin, 'web')
            ->postJson("/api/organizations/{$organization->id}/members", [
                'user_id' => $newUser->id,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $newUser->id,
            'role' => 'member',
        ]);
    }

    public function test_regular_member_cannot_add_another_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $newUser = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $member);

        $this->actingAs($member, 'web')
            ->postJson("/api/organizations/{$organization->id}/members", [
                'user_id' => $newUser->id,
            ])
            ->assertForbidden();
    }

    public function test_duplicate_member_cannot_be_added_twice(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $member);

        $this->actingAs($owner, 'web')
            ->postJson("/api/organizations/{$organization->id}/members", [
                'user_id' => $member->id,
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('organization_members', 2);
    }

    public function test_adding_member_requires_valid_user_id(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganizationWithOwner($owner);

        $this->actingAs($owner, 'web')
            ->postJson("/api/organizations/{$organization->id}/members", [
                'user_id' => 999999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');
    }

    // ---------------------------------------------------------
    // UPDATE MEMBER ROLE
    // ---------------------------------------------------------

    public function test_owner_can_promote_member_to_admin(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $member);

        $this->actingAs($owner, 'web')
            ->patchJson(
                "/api/organizations/{$organization->id}/members/{$member->id}",
                ['role' => 'admin']
            )
            ->assertOk()
            ->assertJsonPath('member.role', 'admin');

        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $member->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_promote_regular_member_to_admin(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $admin, 'admin');
        $this->addMember($organization, $member);

        $this->actingAs($admin, 'web')
            ->patchJson(
                "/api/organizations/{$organization->id}/members/{$member->id}",
                ['role' => 'admin']
            )
            ->assertOk();

        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $member->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_cannot_change_another_admin_role(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $anotherAdmin = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $admin, 'admin');
        $this->addMember($organization, $anotherAdmin, 'admin');

        $this->actingAs($admin, 'web')
            ->patchJson(
                "/api/organizations/{$organization->id}/members/{$anotherAdmin->id}",
                ['role' => 'member']
            )
            ->assertForbidden();
    }

    public function test_regular_member_cannot_change_roles(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $anotherMember = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $member);
        $this->addMember($organization, $anotherMember);

        $this->actingAs($member, 'web')
            ->patchJson(
                "/api/organizations/{$organization->id}/members/{$anotherMember->id}",
                ['role' => 'admin']
            )
            ->assertForbidden();
    }

    public function test_owner_cannot_promote_member_to_owner_using_role_update(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $member);

        $this->actingAs($owner, 'web')
            ->patchJson(
                "/api/organizations/{$organization->id}/members/{$member->id}",
                ['role' => 'owner']
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    public function test_last_owner_cannot_be_demoted(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganizationWithOwner($owner);

        $this->actingAs($owner, 'web')
            ->patchJson(
                "/api/organizations/{$organization->id}/members/{$owner->id}",
                ['role' => 'member']
            )
            ->assertStatus(409);

        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
    }

    public function test_owner_can_demote_another_owner_if_another_owner_remains(): void
    {
        $owner = User::factory()->create();
        $secondOwner = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $secondOwner, 'owner');

        $this->actingAs($owner, 'web')
            ->patchJson(
                "/api/organizations/{$organization->id}/members/{$secondOwner->id}",
                ['role' => 'admin']
            )
            ->assertOk();

        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $secondOwner->id,
            'role' => 'admin',
        ]);
    }

    // ---------------------------------------------------------
    // REMOVE MEMBERS
    // ---------------------------------------------------------

    public function test_owner_can_remove_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $member);

        $this->actingAs($owner, 'web')
            ->deleteJson(
                "/api/organizations/{$organization->id}/members/{$member->id}"
            )
            ->assertOk();

        $this->assertDatabaseMissing('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $member->id,
        ]);

        // Removing membership must not delete the user account.
        $this->assertDatabaseHas('users', [
            'id' => $member->id,
        ]);
    }

    public function test_admin_can_remove_regular_member(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $admin, 'admin');
        $this->addMember($organization, $member);

        $this->actingAs($admin, 'web')
            ->deleteJson(
                "/api/organizations/{$organization->id}/members/{$member->id}"
            )
            ->assertOk();

        $this->assertDatabaseMissing('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_admin_cannot_remove_another_admin(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $anotherAdmin = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $admin, 'admin');
        $this->addMember($organization, $anotherAdmin, 'admin');

        $this->actingAs($admin, 'web')
            ->deleteJson(
                "/api/organizations/{$organization->id}/members/{$anotherAdmin->id}"
            )
            ->assertForbidden();
    }

    public function test_regular_member_cannot_remove_another_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $anotherMember = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $member);
        $this->addMember($organization, $anotherMember);

        $this->actingAs($member, 'web')
            ->deleteJson(
                "/api/organizations/{$organization->id}/members/{$anotherMember->id}"
            )
            ->assertForbidden();
    }

    public function test_last_owner_cannot_be_removed(): void
    {
        $owner = User::factory()->create();
        $organization = $this->createOrganizationWithOwner($owner);

        $this->actingAs($owner, 'web')
            ->deleteJson(
                "/api/organizations/{$organization->id}/members/{$owner->id}"
            )
            ->assertStatus(409);

        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
    }

    public function test_owner_can_remove_another_owner_if_another_owner_remains(): void
    {
        $owner = User::factory()->create();
        $secondOwner = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);
        $this->addMember($organization, $secondOwner, 'owner');

        $this->actingAs($owner, 'web')
            ->deleteJson(
                "/api/organizations/{$organization->id}/members/{$secondOwner->id}"
            )
            ->assertOk();

        $this->assertDatabaseMissing('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $secondOwner->id,
        ]);
    }

    public function test_non_member_cannot_be_removed_from_organization(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $organization = $this->createOrganizationWithOwner($owner);

        $this->actingAs($owner, 'web')
            ->deleteJson(
                "/api/organizations/{$organization->id}/members/{$otherUser->id}"
            )
            ->assertNotFound();
    }
}
