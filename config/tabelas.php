<?php
/**
 * Parâmetros legais, por vigência. Ao sair uma tabela nova, ACRESCENTE um item
 * (não edite os antigos).
 *
 * INSS: Portaria Interministerial MPS/MF nº 13, de 09/01/2026.
 *       A portaria de 2027 ainda não havia sido publicada em 30/12/2026.
 * IRRF: Receita Federal, tabelas 2026 e Lei nº 15.270/2025.
 * Jornada: Emenda Constitucional nº 141/2026 (42h em 16/12/2026, 40h em 16/12/2027).
 */
return [
    'inss' => [
        [
            'vigencia' => '2026-01-01',
            'valida_ate' => '2026-12-31',
            'descricao' => 'Portaria MPS/MF nº 13/2026',
            // [limite superior da faixa, alíquota]; o último limite é o teto.
            'faixas' => [
                [1621.00, 0.075],
                [2902.84, 0.09],
                [4354.27, 0.12],
                [8475.55, 0.14],
            ],
        ],
    ],
    'irrf' => [
        [
            'vigencia' => '2026-01-01',
            'valida_ate' => null,
            'descricao' => 'Tabela mensal 2026 + redução da Lei nº 15.270/2025',
            // [limite superior da base, alíquota, parcela a deduzir]
            'faixas' => [
                [2428.80, 0.0, 0.0],
                [2826.65, 0.075, 182.16],
                [3751.05, 0.15, 394.16],
                [4664.68, 0.225, 675.49],
                [null, 0.275, 908.73],
            ],
            'por_dependente' => 189.59,
            'desconto_simplificado' => 607.20,
            'reducao' => [
                'isento_ate' => 5000.00,
                'maxima' => 312.89,
                'limite' => 7350.00,
                'constante' => 978.62,
                'fator' => 0.133145,
            ],
        ],
    ],
    'fgts' => 0.08,
    // Limite semanal legal, em horas.
    'jornada' => [
        ['vigencia' => '1988-10-05', 'horas' => 44],
        ['vigencia' => '2026-12-16', 'horas' => 42],
        ['vigencia' => '2027-12-16', 'horas' => 40],
    ],
];
