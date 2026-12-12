<?php

namespace App\Exceptions;

use Exception;

class OwnerCannotLeaveException extends Exception
{
    public function __construct(string $message = 'O dono não pode sair da lista. Exclua a lista em vez disso.')
    {
        parent::__construct($message, 409);
    }
}
