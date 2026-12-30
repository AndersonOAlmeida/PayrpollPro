<?php

namespace App\Core;

class Session
{
    private const INATIVIDADE = 7200;

    public function iniciar(): void
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('payrollpro');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => BASE_PATH . '/',
            'secure' => EM_HTTPS,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        if (isset($_SESSION['visto_em']) && time() - $_SESSION['visto_em'] > self::INATIVIDADE) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['visto_em'] = time();
    }

    public function get(string $chave, $padrao = null)
    {
        return $_SESSION[$chave] ?? $padrao;
    }

    public function set(string $chave, $valor): void
    {
        $_SESSION[$chave] = $valor;
    }

    public function remover(string $chave): void
    {
        unset($_SESSION[$chave]);
    }

    public function flash(string $tipo, string $mensagem): void
    {
        $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
    }

    public function consumirFlash(): array
    {
        $mensagens = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        return $mensagens;
    }

    public function regenerar(): void
    {
        session_regenerate_id(true);
    }

    public function destruir(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public function csrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf'];
    }
}
