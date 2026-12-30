<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Models\Usuario;
use App\Repositories\UsuarioRepository;

class AuthService
{
    private const TENTATIVAS = 5;
    private const JANELA_MINUTOS = 15;

    private $db;
    private $usuarios;
    private $sessao;
    private $atual = false;

    public function __construct(Database $db, UsuarioRepository $usuarios, Session $sessao)
    {
        $this->db = $db;
        $this->usuarios = $usuarios;
        $this->sessao = $sessao;
    }

    public function usuario(): ?Usuario
    {
        if ($this->atual === false) {
            $id = $this->sessao->get('usuario_id');
            $usuario = $id ? $this->usuarios->porId((int) $id) : null;
            // Desativação ou troca de senha derrubam as sessões abertas.
            if ($usuario && (!$usuario->ativo || $this->sessao->get('senha_marca') !== $this->marca($usuario))) {
                $this->sessao->destruir();
                $usuario = null;
            }
            $this->atual = $usuario;
        }

        return $this->atual;
    }

    public function entrar(string $login, string $senha, string $ip): Usuario
    {
        $normalizado = strpos($login, '@') === false ? Documento::somenteDigitos($login) : mb_strtolower($login);
        $chave = hash('sha256', $normalizado . '|' . $ip);
        $this->db->executar('DELETE FROM login_tentativas WHERE criado_em < NOW() - INTERVAL 1 DAY');
        $n = $this->db->um(
            'SELECT COUNT(*) AS n FROM login_tentativas WHERE chave = ? AND criado_em > NOW() - INTERVAL ' . self::JANELA_MINUTOS . ' MINUTE',
            [$chave]
        )['n'];
        if ($n >= self::TENTATIVAS) {
            throw new RegraException('Muitas tentativas. Aguarde ' . self::JANELA_MINUTOS . ' minutos e tente novamente.');
        }

        $usuario = $login === '' ? null : $this->usuarios->porLogin($login);
        // Verifica sempre um hash, para o tempo de resposta não revelar quem existe.
        $hash = $usuario && $usuario->senhaHash ? $usuario->senhaHash : '$2y$10$usesomesillystringforsalt$';
        $confere = password_verify($senha, $hash);

        if (!$usuario || !$confere || !$usuario->ativo) {
            $this->db->executar('INSERT INTO login_tentativas (chave) VALUES (?)', [$chave]);
            throw new RegraException('CPF/e-mail ou senha incorretos.');
        }
        $this->db->executar('DELETE FROM login_tentativas WHERE chave = ?', [$chave]);
        $this->iniciarSessao($usuario);

        return $usuario;
    }

    public function sair(): void
    {
        $this->sessao->destruir();
        $this->atual = null;
    }

    public function trocarSenha(Usuario $u, string $atual, string $nova, string $confirmacao): void
    {
        if (!password_verify($atual, (string) $u->senhaHash)) {
            throw new RegraException('A senha atual não confere.');
        }
        self::validarSenha($nova);
        if ($nova !== $confirmacao) {
            throw new RegraException('A confirmação é diferente da nova senha.');
        }
        if ($nova === $atual) {
            throw new RegraException('A nova senha precisa ser diferente da atual.');
        }
        $u->senhaHash = password_hash($nova, PASSWORD_DEFAULT);
        $u->trocarSenha = false;
        $this->usuarios->salvar($u);
        $this->iniciarSessao($u);
    }

    public static function validarSenha(string $senha): void
    {
        if (strlen($senha) < 8 || strlen($senha) > 72 || !preg_match('/[a-z]/i', $senha) || !preg_match('/\d/', $senha)) {
            throw new RegraException('A senha precisa ter de 8 a 72 caracteres, com letras e números.');
        }
    }

    private function iniciarSessao(Usuario $u): void
    {
        $this->sessao->regenerar();
        $this->sessao->remover('csrf');
        $this->sessao->set('usuario_id', $u->id);
        $this->sessao->set('senha_marca', $this->marca($u));
        $this->atual = $u;
    }

    private function marca(Usuario $u): string
    {
        return hash('sha256', (string) $u->senhaHash);
    }
}
