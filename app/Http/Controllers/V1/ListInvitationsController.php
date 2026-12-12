<?php

namespace App\Http\Controllers\V1;

use App\Exceptions\InvitationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreListInvitationRequest;
use App\Http\Resources\ListInvitationCreatedResource;
use App\Http\Resources\ListInvitationResource;
use App\Models\CustomList;
use App\Models\ListInvitation;
use App\Services\ListInvitationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class ListInvitationsController extends Controller implements HasMiddleware
{
    use AuthorizesRequests;

    public static function middleware(): array
    {
        return [
            new Middleware('auth:sanctum', only: ['index', 'store', 'destroy', 'accept']),
            new Middleware('throttle:api', only: ['index', 'destroy', 'accept']),
            new Middleware('throttle:invitations', only: ['store']),
        ];
    }

    public function index(Request $request, CustomList $list, ListInvitationService $service)
    {
        $this->authorize('shareList', $list);

        return response()->json([
            'invitations' => ListInvitationCreatedResource::collection($service->getActive($list)),
        ]);
    }

    public function destroy(CustomList $list, ListInvitation $invitation, ListInvitationService $service)
    {
        $this->authorize('shareList', $list);

        $service->revoke($invitation);

        return response()->json(status: 204);
    }

    public function store(StoreListInvitationRequest $request, CustomList $list, ListInvitationService $service)
    {
        $this->authorize('shareList', $list);

        $invitation = $service->create($list, $request->validated('max_uses'), $request->validated('expires_in_minutes'));

        return response()->json(data: [
            'invitation' => new ListInvitationCreatedResource($invitation)->toArray($request),
        ]);
    }

    /* Público de propósito: permite pré-visualizar o convite (título + accept_url) antes de
    * logar/cadastrar, como nos links de convite do Google Docs/Notion. A segurança depende
    * só da entropia do token (128 bits, ver ListInvitationService::create). accept() é a
    * ação que muda estado e por isso exige auth:sanctum (ver método middleware() da classe). */
    public function show(Request $request, CustomList $list, ListInvitation $invitation)
    {
        return response()->json([
            'invitation' => new ListInvitationResource($invitation)->toArray($request),
        ]);
    }

    public function accept(Request $request, CustomList $list, ListInvitation $invitation, ListInvitationService $service)
    {
        try {
            $accepted = $service->accept($list, $request->user(), $invitation);

            return response()->json([
                'accepted' => $accepted,
            ]);
        } catch (InvitationException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json(['message' => 'Ocorreu um erro ao aceitar o convite.'], 500);
        }
    }
}
