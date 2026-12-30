<?php

namespace App\Core;

class Response
{
    private $status;
    private $corpo;
    private $cabecalhos;

    public function __construct(string $corpo = '', int $status = 200, array $cabecalhos = [])
    {
        $this->corpo = $corpo;
        $this->status = $status;
        $this->cabecalhos = $cabecalhos;
    }

    public static function redirecionar(string $destino, int $status = 303): self
    {
        return new self('', $status, ['Location' => $destino]);
    }

    public function enviar(): void
    {
        http_response_code($this->status);
        $padrao = [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'",
            'Cache-Control' => 'no-store',
        ];
        foreach ($this->cabecalhos + $padrao as $nome => $valor) {
            header($nome . ': ' . $valor);
        }
        echo $this->corpo;
    }
}
