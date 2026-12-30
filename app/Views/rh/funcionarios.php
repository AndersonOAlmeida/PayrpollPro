<div class="cabecalho-pagina">
    <h1 class="titulo-pagina">Funcionários</h1>
    <a class="btn btn--claro" href="<?= e(url('rh/funcionarios/novo')) ?>">Novo funcionário</a>
</div>
<section class="cartao">
    <div class="tabela-rolagem">
        <table>
            <thead><tr><th>Nome</th><th>CPF</th><th>Cargo</th><th>Perfil</th><th>Situação</th><th>Ações</th></tr></thead>
            <tbody>
            <?php foreach ($funcionarios as $f): ?>
                <tr class="<?= $f->ativo ? '' : 'apagado' ?>">
                    <td><?= e($f->nome) ?></td>
                    <td><?= e(\App\Services\Documento::formatarCpf($f->cpf)) ?></td>
                    <td><?= e($f->cargo) ?></td>
                    <td><?= $f->ehRh() ? 'RH' : 'Funcionário' ?></td>
                    <td><?= $f->ativo ? 'Ativo' : 'Inativo' ?></td>
                    <td class="acoes-linha">
                        <a href="<?= e(url("rh/funcionarios/{$f->id}/editar")) ?>">Editar</a>
                        <a href="<?= e(url("rh/ponto/{$f->id}")) ?>">Ponto</a>
                        <?php if ($f->id !== $usuario->id): ?>
                            <form method="post" action="<?= e(url("rh/funcionarios/{$f->id}/status")) ?>"
                                  data-confirmar="<?= $f->ativo ? 'Desativar o acesso desta pessoa?' : 'Reativar o acesso desta pessoa?' ?>">
                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                <button class="btn btn--claro btn--pequeno"><?= $f->ativo ? 'Desativar' : 'Reativar' ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
