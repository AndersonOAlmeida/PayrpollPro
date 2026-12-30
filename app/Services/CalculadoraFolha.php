<?php

namespace App\Services;

use DateTimeImmutable;

/** Holerite mensal e recibo de férias (cálculo simplificado). */
class CalculadoraFolha
{
    private $impostos;

    public function __construct(Impostos $impostos)
    {
        $this->impostos = $impostos;
    }

    /**
     * Salário proporcional à admissão e aos dias de férias (pagos no recibo próprio).
     *
     * @param array<array{0:string,1:string}> $ferias intervalos aprovados [inicio, fim]
     */
    public function holerite(float $salario, int $dependentes, string $competencia, string $admissao, array $ferias): array
    {
        $primeiro = new DateTimeImmutable($competencia . '-01');
        $ultimo = $primeiro->modify('last day of this month');
        $admitido = new DateTimeImmutable($admissao);
        if ($admitido > $ultimo) {
            throw new RegraException('O funcionário ainda não havia sido admitido nesta competência.');
        }

        $inicioContrato = $admitido > $primeiro ? $admitido : $primeiro;
        $diasContrato = $admitido > $primeiro ? max(0, 30 - (int) $admitido->format('j') + 1) : 30;

        $diasFerias = 0;
        $diasCorridos = (int) $inicioContrato->diff($ultimo)->days + 1;
        foreach ($ferias as [$inicio, $fim]) {
            $de = max($inicioContrato, new DateTimeImmutable($inicio));
            $ate = min($ultimo, new DateTimeImmutable($fim));
            if ($de <= $ate) {
                $diasFerias += (int) $de->diff($ate)->days + 1;
            }
        }
        $diasSalario = $diasFerias >= $diasCorridos ? 0 : max(0, $diasContrato - $diasFerias);

        $bruto = round($salario * $diasSalario / 30, 2);
        $data = $primeiro->format('Y-m-d');
        $inss = $this->impostos->inss($bruto, $data);
        $irrf = $this->impostos->irrf($bruto, $inss, $dependentes, $data);

        $itens = [['descricao' => 'Salário', 'referencia' => $diasSalario . ' dias', 'provento' => $bruto, 'desconto' => 0.0]];
        $itens[] = ['descricao' => 'INSS', 'referencia' => '', 'provento' => 0.0, 'desconto' => $inss];
        $itens[] = ['descricao' => 'IRRF', 'referencia' => '', 'provento' => 0.0, 'desconto' => $irrf];

        $aviso = $this->impostos->aviso($data);
        if ($diasFerias > 0) {
            $aviso = trim($aviso . " $diasFerias dia(s) de férias nesta competência são pagos no recibo de férias.");
        }

        return [
            'itens' => $itens,
            'bruto' => $bruto,
            'descontos' => round($inss + $irrf, 2),
            'liquido' => round($bruto - $inss - $irrf, 2),
            'fgts' => $this->impostos->fgts($bruto),
            'aviso' => $aviso,
        ];
    }

    /** 1/3 constitucional; abono pecuniário e seu 1/3 são isentos de INSS e IRRF. */
    public function reciboFerias(float $salario, int $dependentes, string $inicio, int $dias, int $abonoDias): array
    {
        $ferias = round($salario * $dias / 30, 2);
        $terco = round($ferias / 3, 2);
        $abono = round($salario * $abonoDias / 30, 2);
        $tercoAbono = round($abono / 3, 2);

        $tributavel = round($ferias + $terco, 2);
        $inss = $this->impostos->inss($tributavel, $inicio);
        $irrf = $this->impostos->irrf($tributavel, $inss, $dependentes, $inicio);
        $bruto = round($tributavel + $abono + $tercoAbono, 2);

        $itens = [
            ['descricao' => 'Férias', 'referencia' => $dias . ' dias', 'provento' => $ferias, 'desconto' => 0.0],
            ['descricao' => '1/3 constitucional', 'referencia' => '', 'provento' => $terco, 'desconto' => 0.0],
        ];
        if ($abonoDias > 0) {
            $itens[] = ['descricao' => 'Abono pecuniário', 'referencia' => $abonoDias . ' dias', 'provento' => $abono, 'desconto' => 0.0];
            $itens[] = ['descricao' => '1/3 sobre abono', 'referencia' => '', 'provento' => $tercoAbono, 'desconto' => 0.0];
        }
        $itens[] = ['descricao' => 'INSS', 'referencia' => '', 'provento' => 0.0, 'desconto' => $inss];
        $itens[] = ['descricao' => 'IRRF', 'referencia' => '', 'provento' => 0.0, 'desconto' => $irrf];

        return [
            'itens' => $itens,
            'bruto' => $bruto,
            'descontos' => round($inss + $irrf, 2),
            'liquido' => round($bruto - $inss - $irrf, 2),
            'fgts' => $this->impostos->fgts($tributavel),
            'aviso' => $this->impostos->aviso($inicio),
        ];
    }
}
