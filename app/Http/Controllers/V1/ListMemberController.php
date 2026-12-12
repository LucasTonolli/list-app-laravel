<?php

namespace App\Http\Controllers\V1;

use App\Exceptions\OwnerCannotLeaveException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ListMemberResource;
use App\Models\CustomList;
use App\Models\User;
use App\Services\ListMemberService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class ListMemberController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, CustomList $list, ListMemberService $service)
    {
        $this->authorize('viewMembers', $list);

        return response()->json([
            'members' => ListMemberResource::collection($service->getMembers($list)),
        ]);
    }

    public function destroy(CustomList $list, User $member, ListMemberService $service)
    {
        $this->authorize('manageMembers', $list);

        try {
            $service->remove($list, $member->uuid);
        } catch (OwnerCannotLeaveException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(status: 204);
    }

    public function leave(Request $request, CustomList $list, ListMemberService $service)
    {
        $this->authorize('leave', $list);

        try {
            $service->leave($list, $request->user());
        } catch (OwnerCannotLeaveException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(status: 204);
    }
}
