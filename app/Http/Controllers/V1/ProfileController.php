<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\IdentityService;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request, IdentityService $service)
    {
        $user = $service->updateDisplayName($request->user(), $request->validated('display_name'));

        return response()->json([
            'user' => (new UserResource($user))->toArray($request),
        ]);
    }
}
