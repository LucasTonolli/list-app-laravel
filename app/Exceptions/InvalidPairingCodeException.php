<?php

namespace App\Exceptions;

use Exception;

class InvalidPairingCodeException extends Exception
{
    public function __construct(string $message = 'Código de pareamento inválido ou expirado.')
    {
        parent::__construct($message, 422);
    }
}
