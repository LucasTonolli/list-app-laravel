<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIdentityRequest;
use App\Services\IdentityService;

class IdentityController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(StoreIdentityRequest $request, IdentityService $service)
    {
        $token = $service->register($request->validated('display_name'));

        return response()->json([
            'token' => $token,
        ]);
    }
}
