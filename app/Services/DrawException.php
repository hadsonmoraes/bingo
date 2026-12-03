<?php

namespace App\Services;

class DrawException extends \DomainException
{
    public function __construct(string $message, public readonly string $errorCode = 'error')
    {
        parent::__construct($message);
    }
}
