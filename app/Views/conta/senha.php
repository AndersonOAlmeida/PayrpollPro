<section class="cartao cartao--estreito">
    <h1>Minha senha</h1>
    <?php if ($usuario->trocarSenha): ?>
        <div class="alerta alerta--aviso">Sua senha é provisória. Crie uma nova para continuar.</div>
    <?php endif; ?>
    <?php if ($erro): ?><div class="alerta alerta--erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('conta/senha')) ?>" class="formulario">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <label for="atual">Senha atual</label>
        <input id="atual" name="atual" type="password" autocomplete="current-password" required>
        <label for="nova">Nova senha (8 ou mais, com letras e números)</label>
        <input id="nova" name="nova" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
        <label for="confirmacao">Repita a nova senha</label>
        <input id="confirmacao" name="confirmacao" type="password" autocomplete="new-password" required>
        <button class="btn">Salvar</button>
    </form>
</section>
