<?php
/** Espera: $funcionario, $recibo (itens, bruto, descontos, liquido, fgts, aviso) */
$moeda = static function ($v): string {
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
};
?>
<p class="resumo">
    <span><strong><?= e($funcionario->nome) ?></strong></span>
    <span>CPF <?= e(\App\Services\Documento::formatarCpf($funcionario->cpf)) ?></span>
    <span><?= e($funcionario->cargo) ?></span>
</p>
<div class="tabela-rolagem">
    <table class="tabela-recibo">
        <thead><tr><th>Descrição</th><th>Referência</th><th class="valor">Proventos</th><th class="valor">Descontos</th></tr></thead>
        <tbody>
        <?php foreach ($recibo['itens'] as $item): ?>
            <tr>
                <td><?= e($item['descricao']) ?></td>
                <td><?= e($item['referencia']) ?></td>
                <td class="valor"><?= $item['provento'] > 0 ? e($moeda($item['provento'])) : '' ?></td>
                <td class="valor"><?= $item['desconto'] > 0 ? e($moeda($item['desconto'])) : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr><th colspan="2">Totais</th><th class="valor"><?= e($moeda($recibo['bruto'])) ?></th><th class="valor"><?= e($moeda($recibo['descontos'])) ?></th></tr>
        <tr><th colspan="3">Líquido a receber</th><th class="valor"><?= e($moeda($recibo['liquido'])) ?></th></tr>
        </tfoot>
    </table>
</div>
<p class="suave">FGTS do período (depositado pela empresa, não descontado): <?= e($moeda($recibo['fgts'])) ?></p>
<?php if (!empty($recibo['aviso'])): ?><div class="alerta alerta--aviso"><?= e($recibo['aviso']) ?></div><?php endif; ?>
<p class="suave">Cálculo simplificado: não considera horas extras, adicionais, benefícios nem pensão. Não substitui a folha oficial.</p>
