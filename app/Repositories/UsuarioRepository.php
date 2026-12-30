<?php

namespace App\Repositories;

use App\Core\Database;
use App\Models\Usuario;

class UsuarioRepository
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function porId(int $id): ?Usuario
    {
        return $this->hidratar($this->db->um('SELECT * FROM usuarios WHERE id = ?', [$id]));
    }

    /** Login por CPF (com ou sem pontuação) ou e-mail. */
    public function porLogin(string $login): ?Usuario
    {
        if (strpos($login, '@') !== false) {
            return $this->hidratar($this->db->um('SELECT * FROM usuarios WHERE email = ?', [$login]));
        }

        return $this->hidratar($this->db->um('SELECT * FROM usuarios WHERE cpf = ?', [preg_replace('/\D/', '', $login)]));
    }

    /** @return Usuario[] */
    public function todos(bool $somenteAtivos = false): array
    {
        $filtro = $somenteAtivos ? 'WHERE ativo = 1' : '';

        return array_map([Usuario::class, 'deLinha'], $this->db->todos("SELECT * FROM usuarios $filtro ORDER BY ativo DESC, nome"));
    }

    public function emUso(string $campo, string $valor, ?int $ignorarId): bool
    {
        $coluna = $campo === 'cpf' ? 'cpf' : 'email';

        return $this->db->um("SELECT id FROM usuarios WHERE $coluna = ? AND id <> ?", [$valor, (int) $ignorarId]) !== null;
    }

    public function salvar(Usuario $u): int
    {
        $valores = [
            $u->nome, $u->cpf, $u->email, $u->senhaHash, $u->perfil, $u->cargo, $u->salario, $u->dependentes,
            $u->jornadaSemanal, $u->admissao, $u->pontoDesde, (int) $u->ativo, (int) $u->trocarSenha, $u->feriasQuitadasAte,
        ];
        $colunas = ['nome', 'cpf', 'email', 'senha_hash', 'perfil', 'cargo', 'salario', 'dependentes',
            'jornada_semanal', 'admissao', 'controle_ponto_desde', 'ativo', 'trocar_senha', 'ferias_quitadas_ate'];

        if ($u->id === null) {
            $marcas = implode(',', array_fill(0, count($colunas), '?'));
            $this->db->executar('INSERT INTO usuarios (' . implode(',', $colunas) . ") VALUES ($marcas)", $valores);
            $u->id = $this->db->ultimoId();
        } else {
            $sets = implode(' = ?, ', $colunas) . ' = ?';
            $valores[] = $u->id;
            $this->db->executar("UPDATE usuarios SET $sets WHERE id = ?", $valores);
        }

        return $u->id;
    }

    /** Serializa operações concorrentes do mesmo usuário (usar dentro de transação). */
    public function bloquear(int $id): void
    {
        $this->db->um('SELECT id FROM usuarios WHERE id = ? FOR UPDATE', [$id]);
    }

    private function hidratar(?array $linha): ?Usuario
    {
        return $linha ? Usuario::deLinha($linha) : null;
    }
}
