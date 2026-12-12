<?php

namespace App\Http\Controllers\V1;

use App\Exceptions\InvalidPairingCodeException;
use App\Http\Controllers\Controller;
use App\Http\Requests\PairDeviceRequest;
use App\Services\PairingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PairingController extends Controller
{
    /**
     * Aparelho já autenticado gera um código para parear outro aparelho.
     */
    public function store(Request $request, PairingService $service)
    {
        ['code' => $code, 'pairing' => $pairing] = $service->createCode($request->user());

        return response()->json([
            'pairing_code' => [
                'code' => $code,
                'expires_at' => $pairing->expires_at,
            ],
        ], 201);
    }

    /**
     * Aparelho novo (sem token) troca o código por um token da mesma identidade.
     */
    public function pair(PairDeviceRequest $request, PairingService $service)
    {
        try {
            $token = $service->redeem($request->validated('code'));
        } catch (InvalidPairingCodeException $e) {
            throw ValidationException::withMessages(['code' => $e->getMessage()]);
        }

        return response()->json([
            'token' => $token,
        ]);
    }
}
