<?php

namespace App\Exceptions;

use Exception;

final class ErrorMessageException extends Exception
{
    public array $errors;

    public function __construct(array $errors)
    {
        parent::__construct();
        $this->errors = $errors;
    }

    public static function invalidJson(array $errors): self
    {
        return new self($errors);
    }
}
