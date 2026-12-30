<?php
$data = static function (string $d): string {
    return date('d/m/Y', strtotime($d));
};
?>
<h1 class="titulo-pagina">Férias</h1>
<div class="grade grade--duas">
    <section class="cartao">
        <h2>Solicitar</h2>
        <form method="post" action="<?= e(url('ferias')) ?>" class="formulario" data-uma-vez>
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <label for="inicio">Data de início</label>
            <input id="inicio" name="inicio" type="date" min="<?= e($minimo) ?>" required>
            <label for="dias">Dias de descanso</label>
            <input id="dias" name="dias" type="number" min="5" max="30" value="30" required>
            <label for="abono">Dias vendidos (abono pecuniário)</label>
            <input id="abono" name="abono" type="number" min="0" max="10" value="0">
            <button class="btn">Enviar solicitação</button>
        </form>
        <p class="suave">Regras (CLT): 30 dias de antecedência; até 3 períodos, um com 14 dias ou mais e nenhum com menos de 5; o início não pode cair em quinta, sexta, fim de semana ou véspera de feriado.</p>
    </section>
    <section class="cartao">
        <h2>Períodos aquisitivos</h2>
        <?php if (!$periodos): ?><p class="suave">Nenhum período iniciado.</p><?php endif; ?>
        <ul class="lista lista--esquerda">
            <?php foreach (array_reverse($periodos) as $p): ?>
                <li>
                    <strong><?= e($data($p['inicio'])) ?> a <?= e($data($p['fim'])) ?></strong><br>
                    <?php if ($p['completo']): ?>
                        saldo de <?= (int) $p['saldo'] ?> de <?= (int) $p['direito'] ?> dias · gozar até <?= e($data($p['concessivo_fim'])) ?>
                        <?php if ($p['vencido']): ?><span class="etiqueta etiqueta--recusada">vencido</span><?php endif; ?>
                    <?php else: ?>
                        em aquisição
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<section class="cartao">
    <h2>Minhas solicitações</h2>
    <?php if (!$solicitacoes): ?><p class="suave">Você ainda não solicitou férias.</p><?php else: ?>
        <div class="tabela-rolagem">
            <table>
                <thead><tr><th>Período</th><th>Dias</th><th>Abono</th><th>Situação</th><th>Observação</th><th>Ações</th></tr></thead>
                <tbody>
                <?php foreach ($solicitacoes as $s): ?>
                    <tr>
                        <td><?= e($data($s['inicio'])) ?> a <?= e($data($s['fim'])) ?></td>
                        <td><?= (int) $s['dias'] ?></td>
                        <td><?= (int) $s['abono_dias'] ?></td>
                        <td><span class="etiqueta etiqueta--<?= e($s['status']) ?>"><?= e($s['status']) ?></span></td>
                        <td><?= e($s['observacao']) ?></td>
                        <td class="acoes-linha">
                            <?php if (in_array($s['status'], ['pendente', 'aprovada'], true)): ?>
                                <a href="<?= e(url("ferias/{$s['id']}/demonstrativo")) ?>">Demonstrativo</a>
                            <?php endif; ?>
                            <?php if ($s['status'] === 'pendente'): ?>
                                <form method="post" action="<?= e(url("ferias/{$s['id']}/cancelar")) ?>" data-confirmar="Cancelar esta solicitação?">
                                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                    <button class="btn btn--claro btn--pequeno">Cancelar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
