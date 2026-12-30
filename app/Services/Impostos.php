<?php

namespace App\Services;

/** INSS e IRRF a partir das tabelas de config/tabelas.php. */
class Impostos
{
    private $tabelas;

    public function __construct(array $tabelas)
    {
        $this->tabelas = $tabelas;
    }

    /** Tabela mais recente cuja vigência começou até a data. */
    public function vigente(string $tipo, string $data): array
    {
        $escolhida = $this->tabelas[$tipo][0];
        foreach ($this->tabelas[$tipo] as $tabela) {
            if ($tabela['vigencia'] <= $data) {
                $escolhida = $tabela;
            }
        }

        return $escolhida;
    }

    /** Mensagem quando não há tabela cadastrada para a data. */
    public function aviso(string $data): ?string
    {
        $desatualizadas = [];
        foreach (['inss' => 'INSS', 'irrf' => 'IRRF'] as $tipo => $nome) {
            $tabela = $this->vigente($tipo, $data);
            if ($data < $tabela['vigencia'] || ($tabela['valida_ate'] !== null && $data > $tabela['valida_ate'])) {
                $desatualizadas[] = "$nome ({$tabela['descricao']})";
            }
        }

        return $desatualizadas
            ? 'Não há tabela cadastrada para este período. Valores estimados com: ' . implode(', ', $desatualizadas) . '.'
            : null;
    }

    /** Contribuição progressiva: cada alíquota incide só sobre a sua faixa. */
    public function inss(float $bruto, string $data): float
    {
        $total = 0.0;
        $anterior = 0.0;
        foreach ($this->vigente('inss', $data)['faixas'] as [$limite, $aliquota]) {
            if ($bruto <= $anterior) {
                break;
            }
            $total += (min($bruto, $limite) - $anterior) * $aliquota;
            $anterior = $limite;
        }

        return round($total, 2);
    }

    public function irrf(float $bruto, float $inss, int $dependentes, string $data): float
    {
        $tabela = $this->vigente('irrf', $data);
        $deducao = max($inss + $dependentes * $tabela['por_dependente'], $tabela['desconto_simplificado']);
        $base = max(0.0, $bruto - $deducao);

        $imposto = 0.0;
        foreach ($tabela['faixas'] as [$limite, $aliquota, $parcela]) {
            if ($limite === null || $base <= $limite) {
                $imposto = max(0.0, $base * $aliquota - $parcela);
                break;
            }
        }

        $regra = $tabela['reducao'];
        $reducao = 0.0;
        if ($bruto <= $regra['isento_ate']) {
            $reducao = $regra['maxima'];
        } elseif ($bruto <= $regra['limite']) {
            $reducao = max(0.0, $regra['constante'] - $regra['fator'] * $bruto);
        }

        return round(max(0.0, $imposto - $reducao), 2);
    }

    public function fgts(float $bruto): float
    {
        return round($bruto * $this->tabelas['fgts'], 2);
    }
}
