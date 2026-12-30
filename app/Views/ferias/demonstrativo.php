<section class="cartao cartao--medio">
    <div class="cabecalho-pagina">
        <h1>Demonstrativo de férias</h1>
        <button type="button" class="btn btn--claro" data-imprimir>Imprimir</button>
    </div>
    <?php if ($ferias['status'] === 'pendente'): ?>
        <div class="alerta alerta--aviso">Simulação: a solicitação ainda não foi aprovada.</div>
    <?php endif; ?>
    <p>
        Gozo de <?= e(date('d/m/Y', strtotime($ferias['inicio']))) ?> a <?= e(date('d/m/Y', strtotime($ferias['fim']))) ?>
        · retorno em <?= e(date('d/m/Y', strtotime($ferias['fim'] . ' +1 day'))) ?>
        · pagamento até <?= e(date('d/m/Y', strtotime($ferias['inicio'] . ' -2 days'))) ?>
    </p>
    <?php require RAIZ . '/app/Views/parciais/recibo.php'; ?>
</section>
