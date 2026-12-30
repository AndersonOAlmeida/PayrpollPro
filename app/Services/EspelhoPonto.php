<?php

namespace App\Services;

use App\Models\RegistroPonto;
use DateTimeImmutable;

/** Jornada prevista, saldo diário e espelho mensal. */
class EspelhoPonto
{
    /** CLT art. 58, §1º: variações de até 10 minutos no dia não contam. */
    private const TOLERANCIA = 10;

    private $calendario;
    private $limites;

    public function __construct(Calendario $calendario, array $limitesJornada)
    {
        $this->calendario = $calendario;
        $this->limites = $limitesJornada;
    }

    public function limiteSemanal(string $data): int
    {
        $horas = $this->limites[0]['horas'];
        foreach ($this->limites as $limite) {
            if ($limite['vigencia'] <= $data) {
                $horas = $limite['horas'];
            }
        }

        return $horas;
    }

    /** Jornada diária (5 dias por semana), respeitando o contrato e o limite legal da data. */
    public function minutosDiarios(int $contratadas, string $data): int
    {
        return (int) round(min($contratadas, $this->limiteSemanal($data)) * 60 / 5);
    }

    /**
     * @param RegistroPonto[]                $registros indexados por data (Y-m-d)
     * @param array<array{0:string,1:string}> $ferias    intervalos aprovados
     */
    public function mensal(
        string $mes,
        array $registros,
        array $ferias,
        int $jornadaSemanal,
        string $desde,
        DateTimeImmutable $hoje
    ): array {
        $dia = new DateTimeImmutable($mes . '-01');
        $hojeStr = $hoje->format('Y-m-d');
        $dias = [];
        $totais = ['trabalhado' => 0, 'previsto' => 0, 'saldo' => 0, 'faltas' => 0];

        for (; $dia->format('Y-m') === $mes; $dia = $dia->modify('+1 day')) {
            $data = $dia->format('Y-m-d');
            $registro = $registros[$data] ?? null;
            $emFerias = $this->emFerias($data, $ferias);
            $feriado = $this->calendario->feriado($dia);
            $util = $this->calendario->diaUtil($dia) && !$emFerias;
            $contabiliza = $data >= $desde && $data <= $hojeStr;

            $trabalhado = $registro ? $registro->minutosTrabalhados() : 0;
            $previsto = $util && $contabiliza ? $this->minutosDiarios($jornadaSemanal, $data) : 0;
            $saldo = null;
            $situacao = $emFerias ? 'Férias' : ($feriado ?? ($this->calendario->descanso($dia) ? 'Descanso' : ''));

            if ($registro && $registro->completo()) {
                $saldo = $trabalhado - $previsto;
                $saldo = abs($saldo) <= self::TOLERANCIA ? 0 : $saldo;
            } elseif ($registro) {
                $situacao = $data === $hojeStr ? 'Em andamento' : 'Incompleto';
                $previsto = 0;
            } elseif ($previsto > 0 && $data < $hojeStr) {
                $saldo = -$previsto;
                $situacao = 'Falta';
                $totais['faltas']++;
            } else {
                $previsto = 0;
            }

            $totais['trabalhado'] += $trabalhado;
            $totais['previsto'] += $previsto;
            $totais['saldo'] += (int) $saldo;

            $dias[] = [
                'data' => $data,
                'registro' => $registro,
                'trabalhado' => $trabalhado,
                'previsto' => $previsto,
                'saldo' => $saldo,
                'situacao' => $situacao,
                'futuro' => $data > $hojeStr,
            ];
        }

        return ['dias' => $dias, 'totais' => $totais];
    }

    public static function formatar(int $minutos, bool $sinal = false): string
    {
        $prefixo = $minutos < 0 ? '-' : ($sinal && $minutos > 0 ? '+' : '');

        return sprintf('%s%02d:%02d', $prefixo, intdiv(abs($minutos), 60), abs($minutos) % 60);
    }

    private function emFerias(string $data, array $ferias): bool
    {
        foreach ($ferias as [$inicio, $fim]) {
            if ($data >= $inicio && $data <= $fim) {
                return true;
            }
        }

        return false;
    }
}
