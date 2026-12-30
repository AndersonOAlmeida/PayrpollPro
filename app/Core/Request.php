<?php

namespace App\Core;

class Request
{
    private $metodo;
    private $caminho;
    private $query;
    private $post;
    private $ip;

    public function __construct(string $metodo, string $caminho, array $query = [], array $post = [], string $ip = '')
    {
        $this->metodo = strtoupper($metodo);
        $this->caminho = $caminho;
        $this->query = $query;
        $this->post = $post;
        $this->ip = $ip;
    }

    public static function capturar(string $basePath): self
    {
        $caminho = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        if ($basePath !== '' && stripos($caminho, $basePath) === 0) {
            $caminho = substr($caminho, strlen($basePath));
        }

        return new self(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            '/' . ltrim($caminho, '/'),
            $_GET,
            $_POST,
            $_SERVER['REMOTE_ADDR'] ?? ''
        );
    }

    public function metodo(): string
    {
        return $this->metodo;
    }

    public function caminho(): string
    {
        return $this->caminho;
    }

    public function ip(): string
    {
        return $this->ip;
    }

    public function query(string $chave, string $padrao = ''): string
    {
        return $this->texto($this->query, $chave, $padrao);
    }

    public function input(string $chave, string $padrao = ''): string
    {
        return $this->texto($this->post, $chave, $padrao);
    }

    /** Ignora valores que não sejam texto (ex.: campo[]=x). */
    private function texto(array $origem, string $chave, string $padrao): string
    {
        $valor = $origem[$chave] ?? $padrao;

        return is_string($valor) ? trim($valor) : $padrao;
    }
}
