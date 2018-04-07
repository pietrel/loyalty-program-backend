<?php

namespace App\Exceptions;

use RuntimeException;

class LoyaltyRuleException extends RuntimeException
{
    protected $statusCode;

    public function __construct($message, $statusCode = 422)
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
    }

    public function getStatusCode()
    {
        return $this->statusCode;
    }
}
