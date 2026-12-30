<?php
use App\Services\EspelhoPonto;

$semana = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
?>
<div class="cabecalho-pagina">
    <h1 class="titulo-pagina"><?= e($titulo) ?></h1>
    <form method="get" action="<?= e(url($rotaBase)) ?>" class="filtro">
        <label for="mes">Mês</label>
        <input id="mes" type="month" name="mes" value="<?= e($mes) ?>">
        <button class="btn btn--claro">Ver</button>
        <button type="button" class="btn btn--claro" data-imprimir>Imprimir</button>
    </form>
</div>
<section class="cartao">
    <p class="resumo">
        <span><?= e($funcionario->nome) ?> · <?= e(implode('/', array_reverse(explode('-', $mes)))) ?></span>
        <span>Trabalhado: <strong><?= e(EspelhoPonto::formatar($espelho['totais']['trabalhado'])) ?></strong></span>
        <span>Previsto: <strong><?= e(EspelhoPonto::formatar($espelho['totais']['previsto'])) ?></strong></span>
        <span>Saldo: <strong class="<?= $espelho['totais']['saldo'] < 0 ? 'negativo' : 'positivo' ?>"><?= e(EspelhoPonto::formatar($espelho['totais']['saldo'], true)) ?></strong></span>
        <span>Faltas: <strong><?= (int) $espelho['totais']['faltas'] ?></strong></span>
    </p>
    <div class="tabela-rolagem">
        <table>
            <thead>
            <tr>
                <th>Dia</th><th>Entrada</th><th>Intervalo</th><th>Retorno</th><th>Saída</th>
                <th>Trabalhado</th><th>Saldo</th><th>Situação</th>
                <?php if ($podeAjustar): ?><th class="nao-imprimir">Ação</th><?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($espelho['dias'] as $dia): ?>
                <?php $r = $dia['registro']; $ts = strtotime($dia['data']); ?>
                <tr class="<?= $dia['previsto'] === 0 && !$r ? 'apagado' : '' ?>">
                    <td><?= e(date('d/m', $ts)) ?> <?= e($semana[date('w', $ts)]) ?></td>
                    <?php foreach (array_keys(\App\Models\RegistroPonto::MARCACOES) as $campo): ?>
                        <td><?= e($r ? $r->hora($campo) : '—') ?></td>
                    <?php endforeach; ?>
                    <td><?= $r ? e(EspelhoPonto::formatar($dia['trabalhado'])) : '—' ?></td>
                    <td class="<?= $dia['saldo'] < 0 ? 'negativo' : 'positivo' ?>"><?= $dia['saldo'] === null ? '—' : e(EspelhoPonto::formatar($dia['saldo'], true)) ?></td>
                    <td><?= e($dia['situacao']) ?></td>
                    <?php if ($podeAjustar): ?>
                        <td class="nao-imprimir">
                            <?php if (!$dia['futuro']): ?>
                                <a href="<?= e(url("rh/ponto/{$funcionario->id}/ajustar?data={$dia['data']}")) ?>">Ajustar</a>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($ajustes): ?>
    <section class="cartao">
        <h2>Ajustes feitos pelo RH</h2>
        <ul class="lista lista--esquerda">
            <?php foreach ($ajustes as $a): ?>
                <li><?= e(date('d/m/Y', strtotime($a['data']))) ?> — <?= e($a['motivo']) ?>
                    <span class="suave">(<?= e($a['autor']) ?>, em <?= e(date('d/m/Y H:i', strtotime($a['criado_em']))) ?>)</span></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
