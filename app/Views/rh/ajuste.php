<section class="cartao cartao--estreito">
    <h1>Ajustar ponto</h1>
    <p><?= e($alvo->nome) ?> · <?= e(date('d/m/Y', strtotime($data))) ?></p>
    <?php if ($erro): ?><div class="alerta alerta--erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url("rh/ponto/{$alvo->id}/ajustar")) ?>" class="formulario" data-uma-vez>
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="data" value="<?= e($data) ?>">
        <?php foreach (\App\Models\RegistroPonto::MARCACOES as $campo => $rotulo): ?>
            <label for="<?= e($campo) ?>"><?= e($rotulo) ?></label>
            <input id="<?= e($campo) ?>" name="<?= e($campo) ?>" type="time" value="<?= e($horarios[$campo]) ?>">
        <?php endforeach; ?>
        <label for="motivo">Motivo (fica na auditoria)</label>
        <input id="motivo" name="motivo" value="<?= e($motivo) ?>" minlength="5" maxlength="255" required>
        <button class="btn">Salvar ajuste</button>
    </form>
    <p class="suave">Deixe todos os horários vazios para remover o registro do dia.</p>
</section>
