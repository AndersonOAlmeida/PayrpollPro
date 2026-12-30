<h1 class="titulo-pagina">Folha de pagamento</h1>
<section class="cartao">
    <div class="cabecalho-pagina">
        <form method="get" action="<?= e(url('rh/folha')) ?>" class="filtro">
            <label for="mes">Competência</label>
            <input id="mes" type="month" name="mes" value="<?= e($mes) ?>" max="<?= e($mesAtual) ?>">
            <button class="btn btn--claro">Ver</button>
        </form>
        <form method="post" action="<?= e(url('rh/folha')) ?>" data-confirmar="Gerar a folha desta competência? Holerites já gerados serão substituídos.">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="mes" value="<?= e($mes) ?>">
            <button class="btn">Gerar folha de <?= e(implode('/', array_reverse(explode('-', $mes)))) ?></button>
        </form>
    </div>
    <?php if (!$holerites): ?><p class="suave">Folha ainda não gerada para este mês.</p><?php else: ?>
        <div class="tabela-rolagem">
            <table>
                <thead><tr><th>Funcionário</th><th class="valor">Bruto</th><th class="valor">Descontos</th><th class="valor">Líquido</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($holerites as $h): ?>
                    <tr>
                        <td><?= e($h['nome']) ?></td>
                        <td class="valor">R$ <?= e(number_format($h['bruto'], 2, ',', '.')) ?></td>
                        <td class="valor">R$ <?= e(number_format($h['descontos'], 2, ',', '.')) ?></td>
                        <td class="valor">R$ <?= e(number_format($h['liquido'], 2, ',', '.')) ?></td>
                        <td><a href="<?= e(url('holerites/' . $h['id'])) ?>">Abrir</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
