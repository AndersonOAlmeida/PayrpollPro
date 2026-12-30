<?php

namespace App\Core;

/** Lê o arquivo .env. Variáveis de ambiente do servidor têm prioridade. */
class Env
{
    private static $valores = [];

    public static function carregar(string $arquivo): void
    {
        self::$valores = [];
        if (!is_file($arquivo)) {
            return;
        }
        foreach (file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linha) {
            $linha = trim($linha);
            if ($linha === '' || $linha[0] === '#' || strpos($linha, '=') === false) {
                continue;
            }
            [$chave, $valor] = explode('=', $linha, 2);
            self::$valores[trim($chave)] = trim(trim($valor), "\"'");
        }
    }

    public static function get(string $chave, string $padrao = ''): string
    {
        $servidor = getenv($chave);
        if ($servidor !== false && $servidor !== '') {
            return $servidor;
        }
        $valor = self::$valores[$chave] ?? '';

        return $valor !== '' ? $valor : $padrao;
    }
}
