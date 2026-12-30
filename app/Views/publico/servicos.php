<?php
$planos = [
    ['Essential', 5, ['Visualização do holerite', 'Registro de ponto', 'Cadastro de funcionários']],
    ['Professional', 6, ['Visualização do holerite', 'Registro de ponto', 'Cadastro de funcionários', 'Solicitação de férias']],
    ['Enterprise', 7, ['Visualização do holerite', 'Registro e ajuste de ponto', 'Cadastro de funcionários', 'Solicitação de férias']],
];
?>
<h1 class="titulo-pagina">Planos e serviços</h1>
<div class="grade">
    <?php foreach ($planos as [$nome, $preco, $itens]): ?>
        <article class="cartao centro">
            <h2><?= e($nome) ?></h2>
            <p class="numero-grande">R$ <?= (int) $preco ?></p>
            <p class="suave">por funcionário ao mês</p>
            <ul class="lista">
                <?php foreach ($itens as $item): ?><li><?= e($item) ?></li><?php endforeach; ?>
            </ul>
        </article>
    <?php endforeach; ?>
</div>
