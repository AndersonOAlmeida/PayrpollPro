<?php

namespace App\Services;

use App\Models\Usuario;
use App\Repositories\FeriasRepository;
use App\Repositories\HoleriteRepository;
use App\Repositories\UsuarioRepository;
use DateTimeImmutable;

class FolhaService
{
    private $usuarios;
    private $ferias;
    private $holerites;
    private $calculadora;

    public function __construct(
        UsuarioRepository $usuarios,
        FeriasRepository $ferias,
        HoleriteRepository $holerites,
        CalculadoraFolha $calculadora
    ) {
        $this->usuarios = $usuarios;
        $this->ferias = $ferias;
        $this->holerites = $holerites;
        $this->calculadora = $calculadora;
    }

    /** Gera os holerites da competência para os funcionários ativos. */
    public function gerar(string $competencia, Usuario $autor, DateTimeImmutable $hoje): int
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $competencia) || $competencia > $hoje->format('Y-m')) {
            throw new RegraException('Escolha um mês válido, até o mês atual.');
        }
        $ultimoDia = (new DateTimeImmutable("$competencia-01"))->format('Y-m-t');
        $gerados = 0;
        foreach ($this->usuarios->todos(true) as $u) {
            if ($u->salario <= 0 || $u->admissao > $ultimoDia) {
                continue;
            }
            $h = $this->calculadora->holerite(
                $u->salario,
                $u->dependentes,
                $competencia,
                $u->admissao,
                $this->ferias->intervalosAprovados($u->id)
            );
            $this->holerites->salvar($u->id, $competencia, $u->salario, $h, $autor->id);
            $gerados++;
        }

        return $gerados;
    }
}
