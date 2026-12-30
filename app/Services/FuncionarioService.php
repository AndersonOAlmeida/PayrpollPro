<?php

namespace App\Services;

use App\Models\Usuario;
use App\Repositories\UsuarioRepository;
use DateTimeImmutable;

/** Cadastro e edição de funcionários pelo RH. */
class FuncionarioService
{
    private $usuarios;

    public function __construct(UsuarioRepository $usuarios)
    {
        $this->usuarios = $usuarios;
    }

    /**
     * @param array<string,string> $dados campos do formulário
     * @return array<string,string> erros por campo (vazio = salvo)
     */
    public function salvar(Usuario $u, array $dados, Usuario $autor): array
    {
        $erros = [];
        $cpf = Documento::somenteDigitos($dados['cpf']);
        $email = mb_strtolower($dados['email']);
        $salario = $this->numero($dados['salario']);

        if (mb_strlen($dados['nome']) < 3 || mb_strlen($dados['nome']) > 150) {
            $erros['nome'] = 'Informe o nome completo.';
        }
        if (!Documento::cpfValido($cpf)) {
            $erros['cpf'] = 'CPF inválido.';
        } elseif ($this->usuarios->emUso('cpf', $cpf, $u->id)) {
            $erros['cpf'] = 'Já existe um cadastro com este CPF.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $erros['email'] = 'E-mail inválido.';
        } elseif ($this->usuarios->emUso('email', $email, $u->id)) {
            $erros['email'] = 'Já existe um cadastro com este e-mail.';
        }
        if (mb_strlen($dados['cargo']) < 2 || mb_strlen($dados['cargo']) > 80) {
            $erros['cargo'] = 'Informe o cargo.';
        }
        if ($salario === null || $salario <= 0 || $salario > 1000000) {
            $erros['salario'] = 'Informe um salário válido.';
        }
        if (!ctype_digit($dados['dependentes']) || (int) $dados['dependentes'] > 30) {
            $erros['dependentes'] = 'Número inválido.';
        }
        if (!ctype_digit($dados['jornada_semanal']) || (int) $dados['jornada_semanal'] < 5 || (int) $dados['jornada_semanal'] > 44) {
            $erros['jornada_semanal'] = 'Entre 5 e 44 horas.';
        }
        foreach (['admissao', 'controle_ponto_desde'] as $campo) {
            $data = DateTimeImmutable::createFromFormat('!Y-m-d', $dados[$campo]);
            if (!$data || $data->format('Y-m-d') !== $dados[$campo] || $dados[$campo] < '1970-01-01') {
                $erros[$campo] = 'Data inválida.';
            }
        }
        $quitadas = $dados['ferias_quitadas_ate'];
        if ($quitadas !== '') {
            $data = DateTimeImmutable::createFromFormat('!Y-m-d', $quitadas);
            if (!$data || $data->format('Y-m-d') !== $quitadas) {
                $erros['ferias_quitadas_ate'] = 'Data inválida.';
            }
        }
        if (!in_array($dados['perfil'], ['funcionario', 'rh'], true)) {
            $erros['perfil'] = 'Perfil inválido.';
        } elseif ($u->id === $autor->id && $dados['perfil'] !== 'rh') {
            $erros['perfil'] = 'Você não pode remover o seu próprio acesso de RH.';
        }
        if ($dados['senha'] !== '') {
            try {
                AuthService::validarSenha($dados['senha']);
            } catch (RegraException $e) {
                $erros['senha'] = $e->getMessage();
            }
            if ($u->id === $autor->id) {
                $erros['senha'] = 'Para a sua própria senha use a página "Minha senha".';
            }
        } elseif ($u->id === null) {
            $erros['senha'] = 'Defina uma senha provisória.';
        }

        if ($erros) {
            return $erros;
        }

        $u->nome = $dados['nome'];
        $u->cpf = $cpf;
        $u->email = $email;
        $u->cargo = $dados['cargo'];
        $u->salario = $salario;
        $u->dependentes = (int) $dados['dependentes'];
        $u->jornadaSemanal = (int) $dados['jornada_semanal'];
        $u->admissao = $dados['admissao'];
        $u->pontoDesde = max($dados['controle_ponto_desde'], $dados['admissao']);
        $u->perfil = $dados['perfil'];
        $u->feriasQuitadasAte = $quitadas !== '' ? $quitadas : null;
        if ($dados['senha'] !== '') {
            $u->senhaHash = password_hash($dados['senha'], PASSWORD_DEFAULT);
            $u->trocarSenha = true;
        }
        $this->usuarios->salvar($u);

        return [];
    }

    public function alternarStatus(Usuario $u, Usuario $autor): void
    {
        if ($u->id === $autor->id) {
            throw new RegraException('Você não pode desativar o próprio acesso.');
        }
        $u->ativo = !$u->ativo;
        $this->usuarios->salvar($u);
    }

    /** Aceita "3.500,50" ou "3500.50". */
    private function numero(string $texto): ?float
    {
        if (strpos($texto, ',') !== false) {
            $texto = str_replace(',', '.', str_replace('.', '', $texto));
        }

        return is_numeric($texto) ? round((float) $texto, 2) : null;
    }
}
