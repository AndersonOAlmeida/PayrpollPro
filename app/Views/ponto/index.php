<?php
$proxima = $registro->proximaMarcacao();
?>
<section class="cartao cartao--medio centro">
    <h1>Registro de ponto</h1>
    <p class="relogio" data-relogio="<?= (int) $agora->getTimestamp() ?>"><?= e($agora->format('H:i:s')) ?></p>
    <p class="suave"><?= e($agora->format('d/m/Y')) ?> · horário de Brasília (servidor)</p>
    <?php require RAIZ . '/app/Views/parciais/marcacoes.php'; ?>
    <?php if ($proxima): ?>
        <form method="post" action="<?= e(url('ponto')) ?>" data-uma-vez>
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="marcacao" value="<?= e($proxima) ?>">
            <button class="btn btn--grande">Registrar <?= e(mb_strtolower(\App\Models\RegistroPonto::MARCACOES[$proxima])) ?></button>
        </form>
    <?php else: ?>
        <div class="alerta alerta--sucesso">Jornada de hoje concluída.</div>
    <?php endif; ?>
    <p><a href="<?= e(url('ponto/espelho')) ?>">Consultar espelho do mês</a></p>
</section>
