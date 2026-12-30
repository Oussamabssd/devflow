<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationMemberRequest;
use App\Http\Requests\UpdateOrganizationMemberRequest;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrganizationMemberController extends Controller
{
    public function index(Organization $organization): JsonResponse
    {
        $this->authorize('viewMembers', $organization);

        $members = $organization->memberships()
            ->with('user:id,name,email')
            ->orderBy('joined_at')
            ->get()
            ->filter(fn (OrganizationMember $membership) => $membership->user !== null)
            ->map(fn (OrganizationMember $membership) => [
                'id' => $membership->user->id,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'role' => $membership->role,
                'joined_at' => $membership->joined_at,
            ])
            ->values();

        return response()->json([
            'members' => $members,
        ]);
    }

    public function store(
        StoreOrganizationMemberRequest $request,
        Organization $organization
    ): JsonResponse {
        $this->authorize('addMember', $organization);

        $validated = $request->validated();

        $membership = DB::transaction(function () use ($organization, $validated) {
            // Serialize membership changes for this organization.
            Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            $user = User::query()->findOrFail($validated['user_id']);

            $alreadyMember = $organization->memberships()
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyMember) {
                abort(409, 'This user is already an organization member.');
            }

            return $organization->memberships()->create([
                'user_id' => $user->id,
                'role' => 'member',
                'joined_at' => now(),
            ]);
        });

        $membership->load('user:id,name,email');

        return response()->json([
            'message' => 'Member added successfully.',
            'member' => [
                'id' => $membership->user->id,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'role' => $membership->role,
                'joined_at' => $membership->joined_at,
            ],
        ], 201);
    }

    public function update(
        UpdateOrganizationMemberRequest $request,
        Organization $organization,
        User $user
    ): JsonResponse {
        $validated = $request->validated();

        $membership = DB::transaction(function () use (
            $organization,
            $user,
            $validated
        ) {
            // Lock the organization so owner changes cannot race.
            Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            $membership = $organization->memberships()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorize(
                'updateMember',
                [$organization, $membership, $validated['role']]
            );

            // Never allow the organization to lose its final owner.
            if (
                $membership->role === 'owner'
                && $validated['role'] !== 'owner'
            ) {
                $ownerCount = $organization->memberships()
                    ->where('role', 'owner')
                    ->count();

                if ($ownerCount <= 1) {
                    abort(409, 'An organization must have at least one owner.');
                }
            }

            $membership->update([
                'role' => $validated['role'],
            ]);

            return $membership;
        });

        return response()->json([
            'message' => 'Member role updated successfully.',
            'member' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $membership->role,
            ],
        ]);
    }

    public function destroy(
        Organization $organization,
        User $user
    ): JsonResponse {
        DB::transaction(function () use ($organization, $user) {
            // Serialize removals and role changes for this organization.
            Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            $membership = $organization->memberships()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorize(
                'removeMember',
                [$organization, $membership]
            );

            if ($membership->role === 'owner') {
                $ownerCount = $organization->memberships()
                    ->where('role', 'owner')
                    ->count();

                if ($ownerCount <= 1) {
                    abort(409, 'An organization must have at least one owner.');
                }
            }

            $membership->delete();
        });

        return response()->json([
            'message' => 'Member removed successfully.',
        ]);
    }
}
