<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\InvalidPairingCodeException;
use App\Models\PairingCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class PairingService
{
    /** Sem 0/O e 1/I: 32 símbolos, 8 caracteres = 40 bits. */
    public const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const CODE_LENGTH = 8;

    public const TTL_MINUTES = 5;

    /**
     * Gera um código de uso único para parear um novo aparelho com a identidade.
     * Só o hash é salvo; códigos anteriores ainda não usados do usuário são descartados.
     *
     * @return array{code: string, pairing: PairingCode}
     */
    public function createCode(User $user): array
    {
        return DB::transaction(function () use ($user) {
            PairingCode::where('user_uuid', $user->uuid)->whereNull('used_at')->delete();

            $code = $this->generateCode();

            $pairing = PairingCode::create([
                'user_uuid' => $user->uuid,
                'code_hash' => self::hash($code),
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            ]);

            return ['code' => $code, 'pairing' => $pairing];
        });
    }

    /**
     * Troca o código por um token novo da mesma identidade.
     * O UPDATE condicional garante uso único mesmo com requisições concorrentes.
     */
    public function redeem(string $code): string
    {
        return DB::transaction(function () use ($code) {
            $hash = self::hash(self::normalize($code));

            $affected = PairingCode::where('code_hash', $hash)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->update(['used_at' => now()]);

            if ($affected !== 1) {
                throw new InvalidPairingCodeException;
            }

            $user = PairingCode::where('code_hash', $hash)->firstOrFail()->user;

            return $user->createToken('paired-device')->plainTextToken;
        });
    }

    public static function normalize(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    private static function hash(string $code): string
    {
        return hash('sha256', $code);
    }

    private function generateCode(): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return $code;
    }
}
