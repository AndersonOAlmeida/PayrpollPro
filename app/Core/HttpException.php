<?php

namespace App\Core;

class HttpException extends \RuntimeException
{
    public function __construct(int $status, string $mensagem = '')
    {
        parent::__construct($mensagem, $status);
    }
}
