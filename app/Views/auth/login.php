<section class="cartao cartao--estreito">
    <h1>Acesse sua conta</h1>
    <?php if ($erro): ?><div class="alerta alerta--erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('login')) ?>" class="formulario">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <label for="login">CPF ou e-mail</label>
        <input id="login" name="login" value="<?= e($login) ?>" autocomplete="username" required autofocus>
        <label for="senha">Senha</label>
        <input id="senha" name="senha" type="password" autocomplete="current-password" required>
        <button class="btn">Entrar</button>
    </form>
    <p class="suave">Esqueceu a senha? Peça ao RH uma senha provisória.</p>
</section>
