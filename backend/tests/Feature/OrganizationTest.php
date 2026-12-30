<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_organization(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user, 'web')
            ->postJson('/api/organizations', [
                'name' => 'My Company',
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath(
                'message',
                'Organization created successfully.'
            )
            ->assertJsonPath(
                'organization.name',
                'My Company'
            )
            ->assertJsonPath(
                'organization.slug',
                'my-company'
            );

        $this->assertDatabaseHas('organizations', [
            'name' => 'My Company',
            'slug' => 'my-company',
        ]);

        $organization = Organization::where(
            'slug',
            'my-company'
        )->firstOrFail();

        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
    }

    public function test_guest_cannot_create_organization(): void
    {
        $response = $this->postJson('/api/organizations', [
            'name' => 'Unauthorized Company',
        ]);

        $response->assertUnauthorized();

        $this->assertDatabaseMissing('organizations', [
            'name' => 'Unauthorized Company',
        ]);
    }

    public function test_organization_name_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user, 'web')
            ->postJson('/api/organizations', []);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_organization_name_must_be_a_string(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user, 'web')
            ->postJson('/api/organizations', [
                'name' => ['Invalid', 'Name'],
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_organization_name_cannot_exceed_255_characters(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user, 'web')
            ->postJson('/api/organizations', [
                'name' => str_repeat('A', 256),
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_organization_name_is_trimmed_before_creation(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user, 'web')
            ->postJson('/api/organizations', [
                'name' => '  My Company  ',
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('organization.name', 'My Company')
            ->assertJsonPath('organization.slug', 'my-company');

        $this->assertDatabaseHas('organizations', [
            'name' => 'My Company',
            'slug' => 'my-company',
        ]);
    }

    public function test_duplicate_organization_names_generate_unique_slugs(): void
    {
        $user = User::factory()->create();

        $firstResponse = $this
            ->actingAs($user, 'web')
            ->postJson('/api/organizations', [
                'name' => 'My Company',
            ]);

        $secondResponse = $this->postJson('/api/organizations', [
            'name' => 'My Company',
        ]);

        $firstResponse
            ->assertCreated()
            ->assertJsonPath('organization.slug', 'my-company');

        $secondResponse
            ->assertCreated()
            ->assertJsonPath('organization.slug', 'my-company-2');

        $this->assertDatabaseCount('organizations', 2);
    }

    public function test_soft_deleted_organization_slug_is_not_reused(): void
    {
        $user = User::factory()->create();

        $organization = Organization::create([
            'name' => 'My Company',
            'slug' => 'my-company',
        ]);

        $organization->delete();

        $response = $this
            ->actingAs($user, 'web')
            ->postJson('/api/organizations', [
                'name' => 'My Company',
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('organization.slug', 'my-company-2');

        $this->assertDatabaseCount('organizations', 2);
    }

    public function test_organization_name_without_slug_characters_uses_fallback_slug(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user, 'web')
            ->postJson('/api/organizations', [
                'name' => '!!!',
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('organization.name', '!!!')
            ->assertJsonPath('organization.slug', 'organization');

        $this->assertDatabaseHas('organizations', [
            'name' => '!!!',
            'slug' => 'organization',
        ]);
    }

    public function test_user_can_only_see_their_own_organizations(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $myOrganization = Organization::create([
            'name' => 'My Company',
            'slug' => 'my-company',
        ]);

        $anotherOrganization = Organization::create([
            'name' => 'Another Company',
            'slug' => 'another-company',
        ]);

        $myOrganization->memberships()->create([
            'user_id' => $user->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $anotherOrganization->memberships()->create([
            'user_id' => $anotherUser->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $response = $this
            ->actingAs($user, 'web')
            ->getJson('/api/organizations');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'organizations')
            ->assertJsonPath(
                'organizations.0.name',
                'My Company'
            )
            ->assertJsonPath(
                'organizations.0.slug',
                'my-company'
            );

        $response->assertJsonMissing([
            'name' => 'Another Company',
            'slug' => 'another-company',
        ]);
    }

public function test_user_can_see_multiple_organizations(): void
    {
        $user = User::factory()->create();

        $firstOrganization = Organization::create([
            'name' => 'First Company',
            'slug' => 'first-company',
        ]);

        $secondOrganization = Organization::create([
            'name' => 'Second Company',
            'slug' => 'second-company',
        ]);

        $firstOrganization->memberships()->create([
            'user_id' => $user->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $secondOrganization->memberships()->create([
            'user_id' => $user->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);

        $response = $this
            ->actingAs($user, 'web')
            ->getJson('/api/organizations');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'organizations')
            ->assertJsonFragment([
                'name' => 'First Company',
                'slug' => 'first-company',
            ])
            ->assertJsonFragment([
                'name' => 'Second Company',
                'slug' => 'second-company',
            ]);
    }

    public function test_soft_deleted_organizations_are_not_listed(): void
    {
        $user = User::factory()->create();

        $activeOrganization = Organization::create([
            'name' => 'Active Company',
            'slug' => 'active-company',
        ]);

        $deletedOrganization = Organization::create([
            'name' => 'Deleted Company',
            'slug' => 'deleted-company',
        ]);

        $activeOrganization->memberships()->create([
            'user_id' => $user->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $deletedOrganization->memberships()->create([
            'user_id' => $user->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $deletedOrganization->delete();

        $response = $this
            ->actingAs($user, 'web')
            ->getJson('/api/organizations');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'organizations')
            ->assertJsonFragment([
                'name' => 'Active Company',
                'slug' => 'active-company',
            ]);

        $response->assertJsonMissing([
            'name' => 'Deleted Company',
            'slug' => 'deleted-company',
        ]);
    }

    public function test_guest_cannot_list_organizations(): void
    {
        $response = $this->getJson('/api/organizations');

        $response->assertUnauthorized();
    }

}
