<?php
$acao = $alvo->id ? "rh/funcionarios/{$alvo->id}/editar" : 'rh/funcionarios/novo';
$campo = static function (string $nome, string $rotulo, string $atributos = '') use ($dados, $erros) {
    echo '<div class="campo"><label for="' . $nome . '">' . e($rotulo) . '</label>'
        . '<input id="' . $nome . '" name="' . $nome . '" value="' . e($dados[$nome]) . '" ' . $atributos . '>'
        . (isset($erros[$nome]) ? '<small class="negativo">' . e($erros[$nome]) . '</small>' : '')
        . '</div>';
};
?>
<section class="cartao cartao--medio">
    <h1><?= e($titulo) ?></h1>
    <?php if ($erros): ?><div class="alerta alerta--erro" role="alert">Corrija os campos indicados.</div><?php endif; ?>
    <form method="post" action="<?= e(url($acao)) ?>" class="formulario formulario--colunas" data-uma-vez>
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <?php
        $campo('nome', 'Nome completo', 'required maxlength="150"');
        $campo('cpf', 'CPF', 'required inputmode="numeric" maxlength="14"');
        $campo('email', 'E-mail', 'type="email" required');
        $campo('cargo', 'Cargo', 'required maxlength="80"');
        $campo('salario', 'Salário (R$)', 'required inputmode="decimal"');
        $campo('dependentes', 'Dependentes (IRRF)', 'type="number" min="0" max="30" required');
        $campo('jornada_semanal', 'Jornada semanal contratada (h)', 'type="number" min="5" max="44" required');
        $campo('admissao', 'Data de admissão', 'type="date" required');
        $campo('controle_ponto_desde', 'Controlar ponto a partir de', 'type="date" required');
        $campo('ferias_quitadas_ate', 'Férias anteriores já gozadas até (opcional)', 'type="date"');
        ?>
        <div class="campo">
            <label for="perfil">Perfil</label>
            <select id="perfil" name="perfil">
                <option value="funcionario" <?= $dados['perfil'] === 'funcionario' ? 'selected' : '' ?>>Funcionário</option>
                <option value="rh" <?= $dados['perfil'] === 'rh' ? 'selected' : '' ?>>RH / Administrador</option>
            </select>
            <?php if (isset($erros['perfil'])): ?><small class="negativo"><?= e($erros['perfil']) ?></small><?php endif; ?>
        </div>
        <?php $campo('senha', $alvo->id ? 'Nova senha provisória (deixe vazio para manter)' : 'Senha provisória', 'type="password" autocomplete="new-password"'); ?>
        <div class="campo campo--total">
            <button class="btn">Salvar</button>
            <a href="<?= e(url('rh/funcionarios')) ?>">Voltar</a>
        </div>
    </form>
</section>
