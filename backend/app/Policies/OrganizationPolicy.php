<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

class OrganizationPolicy
{
    public function viewMembers(User $user, Organization $organization): bool
    {
        return $organization->memberships()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function addMember(User $user, Organization $organization): bool
    {
        return $organization->memberships()
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();
    }

    public function updateMember(
        User $user,
        Organization $organization,
        OrganizationMember $target,
        string $newRole
    ): bool {
        if ($target->organization_id !== $organization->id) {
            return false;
        }

        if (! in_array($newRole, ['admin', 'member'], true)) {
            return false;
        }

        $actorRole = $organization->memberships()
            ->where('user_id', $user->id)
            ->value('role');

        if ($actorRole === 'owner') {
            return true;
        }

        return $actorRole === 'admin' && $target->role === 'member';
    }

    public function removeMember(
        User $user,
        Organization $organization,
        OrganizationMember $target
    ): bool {
        if ($target->organization_id !== $organization->id) {
            return false;
        }

        $actorRole = $organization->memberships()
            ->where('user_id', $user->id)
            ->value('role');

        if ($actorRole === 'owner') {
            return true;
        }

        return $actorRole === 'admin' && $target->role === 'member';
    }
}
