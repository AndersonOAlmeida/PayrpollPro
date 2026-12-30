<?php

namespace App\Services;

use DateTimeImmutable;

/** Regras de férias da CLT (arts. 129 a 145). */
class RegrasFerias
{
    private const AVISO_DIAS = 30;

    private $calendario;

    public function __construct(Calendario $calendario)
    {
        $this->calendario = $calendario;
    }

    /** Art. 130: faltas injustificadas reduzem os dias de direito. */
    public function diasDeDireito(int $faltas): int
    {
        foreach ([5 => 30, 14 => 24, 23 => 18, 32 => 12] as $limite => $dias) {
            if ($faltas <= $limite) {
                return $dias;
            }
        }

        return 0;
    }

    /**
     * Períodos aquisitivos desde a admissão, com o saldo de cada um.
     *
     * @param array $solicitacoes linhas com periodo_inicio, dias, abono_dias, status, faltas
     */
    public function periodos(string $admissao, array $solicitacoes, DateTimeImmutable $hoje, ?string $quitadasAte = null): array
    {
        $periodos = [];
        $base = new DateTimeImmutable($admissao);
        for ($i = 0; ; $i++) {
            $inicio = $base->modify("+$i years");
            if ($inicio > $hoje) {
                break;
            }
            $fim = $base->modify('+' . ($i + 1) . ' years')->modify('-1 day');
            $concessivo = $base->modify('+' . ($i + 2) . ' years')->modify('-1 day');
            $chave = $inicio->format('Y-m-d');

            $ativas = array_values(array_filter($solicitacoes, static function ($s) use ($chave) {
                return $s['periodo_inicio'] === $chave && in_array($s['status'], ['pendente', 'aprovada'], true);
            }));
            $faltas = $ativas ? max(array_map('intval', array_column($ativas, 'faltas'))) : 0;
            $direito = $this->diasDeDireito($faltas);
            $usados = array_sum(array_column($ativas, 'dias')) + array_sum(array_column($ativas, 'abono_dias'));
            $completo = $fim < $hoje;
            if ($quitadasAte !== null && $fim->format('Y-m-d') <= $quitadasAte) {
                $usados = max($usados, $direito);
            }

            $periodos[] = [
                'inicio' => $chave,
                'fim' => $fim->format('Y-m-d'),
                'concessivo_fim' => $concessivo->format('Y-m-d'),
                'completo' => $completo,
                'vencido' => $completo && $concessivo < $hoje && $usados < $direito,
                'direito' => $direito,
                'usados' => $usados,
                'saldo' => max(0, $direito - $usados),
                'solicitacoes' => $ativas,
            ];
        }

        return $periodos;
    }

    /**
     * @param array $solicitacoes todas as solicitações do funcionário
     * @return array{periodo_inicio:string, fim:string, alerta:?string}
     */
    public function validar(
        string $admissao,
        array $solicitacoes,
        string $inicioTexto,
        int $dias,
        int $abono,
        DateTimeImmutable $hoje,
        ?string $quitadasAte = null
    ): array {
        $inicio = $this->data($inicioTexto);
        $hoje = $hoje->setTime(0, 0);

        if ($dias < 5) {
            throw new RegraException('Cada período de férias precisa ter pelo menos 5 dias (art. 134, §1º).');
        }
        if ($abono < 0) {
            throw new RegraException('Quantidade de dias de abono inválida.');
        }
        if ($inicio < $hoje->modify('+' . self::AVISO_DIAS . ' days')) {
            throw new RegraException('Solicite com pelo menos 30 dias de antecedência (art. 135).');
        }
        $this->validarDiaDeInicio($inicio);

        $periodo = null;
        foreach ($this->periodos($admissao, $solicitacoes, $hoje, $quitadasAte) as $candidato) {
            if ($candidato['completo'] && $candidato['saldo'] > 0) {
                $periodo = $candidato;
                break;
            }
        }
        if ($periodo === null) {
            throw new RegraException('Você não tem saldo de férias: é preciso completar 12 meses de trabalho (período aquisitivo).');
        }

        $this->validarDivisao($periodo, $dias, $abono);

        $fim = $inicio->modify('+' . ($dias - 1) . ' days');
        foreach ($solicitacoes as $s) {
            if (in_array($s['status'], ['pendente', 'aprovada'], true)
                && $inicio->format('Y-m-d') <= $s['fim'] && $fim->format('Y-m-d') >= $s['inicio']) {
                throw new RegraException('As datas se sobrepõem a outra solicitação de férias.');
            }
        }

        return [
            'periodo_inicio' => $periodo['inicio'],
            'fim' => $fim->format('Y-m-d'),
            'alerta' => $fim->format('Y-m-d') > $periodo['concessivo_fim']
                ? 'As férias ultrapassam o período concessivo e são devidas em dobro (art. 137).'
                : null,
        ];
    }

    private function validarDivisao(array $periodo, int $dias, int $abono): void
    {
        $anteriores = $periodo['solicitacoes'];
        if ($abono > intdiv($periodo['direito'], 3)) {
            throw new RegraException('O abono pecuniário é limitado a 1/3 das férias (art. 143).');
        }
        if ($abono > 0 && array_sum(array_column($anteriores, 'abono_dias')) > 0) {
            throw new RegraException('O abono deste período aquisitivo já foi solicitado.');
        }
        $resto = $periodo['saldo'] - $dias - $abono;
        if ($resto < 0) {
            throw new RegraException("Saldo insuficiente: restam {$periodo['saldo']} dias neste período.");
        }
        if ($resto > 0 && $resto < 5) {
            throw new RegraException("Sobrariam só $resto dia(s), e nenhum período pode ter menos de 5.");
        }
        if ($resto > 0 && count($anteriores) >= 2) {
            throw new RegraException('As férias podem ser divididas em no máximo 3 períodos: use todo o saldo restante.');
        }
        $temLongo = $dias >= 14 || ($anteriores && max(array_column($anteriores, 'dias')) >= 14);
        if ($periodo['direito'] >= 14 && !$temLongo && $resto < 14) {
            throw new RegraException('Um dos períodos precisa ter pelo menos 14 dias (art. 134, §1º).');
        }
    }

    /** Art. 134, §3º: não começa nos 2 dias antes de feriado ou descanso semanal. */
    public function validarDiaDeInicio(DateTimeImmutable $inicio): void
    {
        foreach ([0, 1, 2] as $depois) {
            if (!$this->calendario->diaUtil($inicio->modify("+$depois days"))) {
                throw new RegraException('As férias não podem começar em descanso, feriado ou nos 2 dias que os antecedem.');
            }
        }
    }

    private function data(string $texto): DateTimeImmutable
    {
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
        if (!$data || $data->format('Y-m-d') !== $texto) {
            throw new RegraException('Informe uma data de início válida.');
        }

        return $data;
    }
}
