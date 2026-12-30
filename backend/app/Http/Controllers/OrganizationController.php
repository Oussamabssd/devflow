<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationRequest;
use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationController extends Controller
{
    public function store(StoreOrganizationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                $organization = DB::transaction(
                    function () use ($validated, $request) {
                        $baseSlug = Str::slug($validated['name']) ?: 'organization';
                        $slug = $baseSlug;
                        $counter = 2;

                        while (
                            Organization::withTrashed()
                                ->where('slug', $slug)
                                ->exists()
                        ) {
                            $slug = "{$baseSlug}-{$counter}";
                            $counter++;
                        }

                        $organization = Organization::create([
                            'name' => $validated['name'],
                            'slug' => $slug,
                        ]);

                        $organization->memberships()->create([
                            'user_id' => $request->user()->id,
                            'role' => 'owner',
                            'joined_at' => now(),
                        ]);

                        return $organization;
                    }
                );

                break;
            } catch (QueryException $exception) {
                $databaseMessage = $exception->errorInfo[2]
                    ?? $exception->getMessage();

                $isSlugConflict =
                    ($exception->errorInfo[0] ?? null) === '23505'
                    && str_contains(
                        $databaseMessage,
                        'organizations_slug_unique'
                    );

                if (!$isSlugConflict || $attempt === 5) {
                    throw $exception;
                }
            }
        }

        return response()->json([
            'message' => 'Organization created successfully.',
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
            ],
        ], 201);
    }

    public function index(\Illuminate\Http\Request $request): JsonResponse
    {
        $organizations = $request->user()
            ->organizations()
            ->get(['organizations.id', 'organizations.name', 'organizations.slug']);

        return response()->json([
            'organizations' => $organizations,
        ]);
    }
}
