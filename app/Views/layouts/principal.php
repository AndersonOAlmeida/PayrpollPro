<?php
$link = static function (string $caminho, string $texto) use ($rota) {
    $alvo = '/' . $caminho;
    $ativo = $rota === $alvo || ($caminho !== '' && strpos($rota, $alvo . '/') === 0);

    return '<li><a href="' . e(url($caminho)) . '"' . ($ativo ? ' aria-current="page"' : '') . '>' . e($texto) . '</a></li>';
};
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · PayrollPro</title>
    <link rel="icon" href="<?= e(asset('img/logo.png')) ?>" type="image/png">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<header class="topo">
    <div class="topo__linha">
        <a class="marca" href="<?= e(url($usuario ? 'painel' : '')) ?>">
            <img src="<?= e(asset('img/logo.png')) ?>" alt="" width="44" height="44">
            <span>PayrollPro</span>
        </a>
        <button class="menu-botao" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
        <nav id="menu" class="menu" aria-label="Principal">
            <ul>
                <?php if ($usuario): ?>
                    <?= $link('painel', 'Painel') ?>
                    <?= $link('ponto', 'Ponto') ?>
                    <?= $link('ferias', 'Férias') ?>
                    <?= $link('holerites', 'Holerites') ?>
                    <?= $link('conta/senha', 'Minha senha') ?>
                    <li>
                        <form method="post" action="<?= e(url('logout')) ?>">
                            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                            <button class="btn btn--claro btn--pequeno">Sair</button>
                        </form>
                    </li>
                <?php else: ?>
                    <?= $link('', 'Início') ?>
                    <?= $link('servicos', 'Serviços') ?>
                    <?= $link('sobre', 'Sobre nós') ?>
                    <li><a class="btn btn--claro btn--pequeno" href="<?= e(url('login')) ?>">Acessar conta</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <?php if ($usuario && $usuario->ehRh()): ?>
        <nav class="submenu" aria-label="Recursos humanos">
            <ul>
                <li class="submenu__rotulo">RH</li>
                <?= $link('rh/funcionarios', 'Funcionários') ?>
                <?= $link('rh/ferias', 'Aprovar férias') ?>
                <?= $link('rh/folha', 'Folha') ?>
            </ul>
        </nav>
    <?php endif; ?>
</header>
<main id="conteudo" class="pagina">
    <?php foreach ($mensagens ?? [] as $m): ?>
        <div class="alerta alerta--<?= e($m['tipo']) ?>" role="status"><?= e($m['mensagem']) ?></div>
    <?php endforeach; ?>
    <?= $conteudo ?>
</main>
<footer class="rodape">PayrollPro · projeto acadêmico</footer>
</body>
</html>
