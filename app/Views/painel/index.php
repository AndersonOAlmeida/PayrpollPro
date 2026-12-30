<?php use App\Services\EspelhoPonto; ?>
<h1 class="titulo-pagina">Olá, <?= e($usuario->primeiroNome()) ?></h1>
<div class="grade">
    <article class="cartao cartao--largo">
        <h2>Jornada de <?= e(date('d/m', strtotime($registro->data))) ?></h2>
        <?php require RAIZ . '/app/Views/parciais/marcacoes.php'; ?>
        <a class="btn" href="<?= e(url('ponto')) ?>">Registrar ponto</a>
    </article>
    <article class="cartao">
        <h2>Horas no mês</h2>
        <p class="numero-grande"><?= e(EspelhoPonto::formatar($totais['trabalhado'])) ?></p>
        <p>Saldo: <strong class="<?= $totais['saldo'] < 0 ? 'negativo' : 'positivo' ?>"><?= e(EspelhoPonto::formatar($totais['saldo'], true)) ?></strong></p>
        <a href="<?= e(url('ponto/espelho')) ?>">Ver espelho</a>
    </article>
    <article class="cartao">
        <h2>Saldo de férias</h2>
        <p class="numero-grande"><?= (int) $saldoFerias ?></p>
        <p>dias disponíveis</p>
        <a href="<?= e(url('ferias')) ?>">Solicitar férias</a>
    </article>
    <article class="cartao">
        <h2>Último holerite</h2>
        <?php if ($holerite): ?>
            <p class="numero-grande">R$ <?= e(number_format($holerite['liquido'], 2, ',', '.')) ?></p>
            <p>líquido · <?= e(implode('/', array_reverse(explode('-', $holerite['competencia'])))) ?></p>
            <a href="<?= e(url('holerites/' . $holerite['id'])) ?>">Abrir</a>
        <?php else: ?>
            <p class="suave">Nenhum holerite gerado ainda.</p>
        <?php endif; ?>
    </article>
    <?php if ($usuario->ehRh()): ?>
        <article class="cartao">
            <h2>Pendências do RH</h2>
            <p class="numero-grande"><?= (int) $pendentes ?></p>
            <p>solicitações de férias</p>
            <a href="<?= e(url('rh/ferias')) ?>">Analisar</a>
        </article>
    <?php endif; ?>
</div>
