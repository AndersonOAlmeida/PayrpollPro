<h1 class="titulo-pagina">Aprovação de férias</h1>
<section class="cartao">
    <?php if (!$solicitacoes): ?><p class="suave">Nenhuma solicitação.</p><?php else: ?>
        <div class="tabela-rolagem">
            <table>
                <thead><tr><th>Funcionário</th><th>Período</th><th>Dias</th><th>Abono</th><th>Situação</th><th>Decisão</th></tr></thead>
                <tbody>
                <?php foreach ($solicitacoes as $s): ?>
                    <tr>
                        <td><?= e($s['nome']) ?></td>
                        <td><?= e(date('d/m/Y', strtotime($s['inicio']))) ?> a <?= e(date('d/m/Y', strtotime($s['fim']))) ?></td>
                        <td><?= (int) $s['dias'] ?></td>
                        <td><?= (int) $s['abono_dias'] ?></td>
                        <td><span class="etiqueta etiqueta--<?= e($s['status']) ?>"><?= e($s['status']) ?></span></td>
                        <td>
                            <?php $cancelavel = $s['status'] === 'aprovada' && $s['inicio'] > $hoje; ?>
                            <?php if (in_array($s['status'], ['pendente', 'aprovada'], true)): ?>
                                <a href="<?= e(url("ferias/{$s['id']}/demonstrativo")) ?>">Demonstrativo</a>
                            <?php endif; ?>
                            <?php if (($s['status'] === 'pendente' || $cancelavel) && (int) $s['usuario_id'] !== $usuario->id): ?>
                                <form method="post" action="<?= e(url("rh/ferias/{$s['id']}/decidir")) ?>" class="decisao">
                                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                    <?php if ($s['status'] === 'pendente'): ?>
                                        <label>Faltas injustificadas no período
                                            <input type="number" name="faltas" min="0" max="365" value="0">
                                        </label>
                                    <?php endif; ?>
                                    <label>Observação <input name="observacao" maxlength="255"></label>
                                    <?php if ($s['status'] === 'pendente'): ?>
                                        <button class="btn btn--pequeno" name="decisao" value="aprovar">Aprovar</button>
                                        <button class="btn btn--claro btn--pequeno" name="decisao" value="recusar">Recusar</button>
                                    <?php else: ?>
                                        <button class="btn btn--claro btn--pequeno" name="decisao" value="cancelar">Cancelar férias</button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
