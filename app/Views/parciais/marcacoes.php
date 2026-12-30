<ol class="marcacoes">
    <?php foreach (\App\Models\RegistroPonto::MARCACOES as $campo => $rotulo): ?>
        <li class="<?= $registro->$campo ? 'feita' : '' ?>">
            <span><?= e($rotulo) ?></span>
            <strong><?= e($registro->hora($campo)) ?></strong>
        </li>
    <?php endforeach; ?>
</ol>
