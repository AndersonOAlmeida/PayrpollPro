<h1 class="titulo-pagina">Holerites</h1>
<section class="cartao">
    <?php if (!$holerites): ?>
        <p class="suave">Nenhum holerite disponível. Eles aparecem aqui quando o RH gera a folha do mês.</p>
    <?php else: ?>
        <div class="tabela-rolagem">
            <table>
                <thead><tr><th>Competência</th><th class="valor">Bruto</th><th class="valor">Descontos</th><th class="valor">Líquido</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($holerites as $h): ?>
                    <tr>
                        <td><?= e(implode('/', array_reverse(explode('-', $h['competencia'])))) ?></td>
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
