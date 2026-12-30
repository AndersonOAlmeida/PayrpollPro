<?php

namespace App\Models;

class Usuario
{
    public $id;
    public $nome;
    public $cpf;
    public $email;
    public $senhaHash;
    public $perfil = 'funcionario';
    public $cargo = '';
    public $salario = 0.0;
    public $dependentes = 0;
    public $jornadaSemanal = 44;
    public $admissao;
    public $pontoDesde;
    /** Períodos aquisitivos encerrados até esta data já foram gozados fora do sistema. */
    public $feriasQuitadasAte;
    public $ativo = true;
    public $trocarSenha = false;

    public static function deLinha(array $l): self
    {
        $u = new self();
        $u->id = (int) $l['id'];
        $u->nome = $l['nome'];
        $u->cpf = $l['cpf'];
        $u->email = $l['email'];
        $u->senhaHash = $l['senha_hash'];
        $u->perfil = $l['perfil'];
        $u->cargo = $l['cargo'];
        $u->salario = (float) $l['salario'];
        $u->dependentes = (int) $l['dependentes'];
        $u->jornadaSemanal = (int) $l['jornada_semanal'];
        $u->admissao = $l['admissao'];
        $u->pontoDesde = $l['controle_ponto_desde'];
        $u->feriasQuitadasAte = $l['ferias_quitadas_ate'];
        $u->ativo = (bool) $l['ativo'];
        $u->trocarSenha = (bool) $l['trocar_senha'];

        return $u;
    }

    public function ehRh(): bool
    {
        return $this->perfil === 'rh';
    }

    public function primeiroNome(): string
    {
        return explode(' ', trim($this->nome))[0];
    }
}
