<section class="cartao cartao--estreito centro">
    <p class="numero-grande"><?= (int) $status ?></p>
    <h1><?= e($titulo) ?></h1>
    <?php if ($mensagem !== ''): ?><p class="pre"><?= e($mensagem) ?></p><?php endif; ?>
    <p><a class="btn" href="<?= e(url()) ?>">Voltar ao início</a></p>
</section>
