<?php $recibo = $holerite; ?>
<section class="cartao cartao--medio">
    <div class="cabecalho-pagina">
        <h1>Holerite <?= e(implode('/', array_reverse(explode('-', $holerite['competencia'])))) ?></h1>
        <button type="button" class="btn btn--claro" data-imprimir>Imprimir</button>
    </div>
    <?php require RAIZ . '/app/Views/parciais/recibo.php'; ?>
</section>
