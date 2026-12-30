<?php
/** Testes das regras de negócio, sem banco: php tests/unit.php [filtro] */

require dirname(__DIR__) . '/config/geral.php';

use App\Core\UrlDetector;
use App\Models\RegistroPonto;
use App\Services\AjustePonto;
use App\Services\CalculadoraFolha;
use App\Services\Calendario;
use App\Services\Documento;
use App\Services\EspelhoPonto;
use App\Services\Impostos;
use App\Services\RegraException;
use App\Services\RegrasFerias;

$testes = [];
function teste(string $nome, callable $corpo): void
{
    $GLOBALS['testes'][$nome] = $corpo;
}
function igual($esperado, $obtido, string $contexto = ''): void
{
    if ($esperado !== $obtido) {
        throw new RuntimeException(trim("$contexto esperado " . var_export($esperado, true) . ', obtido ' . var_export($obtido, true)));
    }
}
function recusa(callable $acao, string $trecho): void
{
    try {
        $acao();
    } catch (RegraException $e) {
        if (mb_stripos($e->getMessage(), $trecho) === false) {
            throw new RuntimeException("mensagem inesperada: {$e->getMessage()}");
        }

        return;
    }
    throw new RuntimeException("deveria recusar: $trecho");
}

$tabelas = require RAIZ . '/config/tabelas.php';
$impostos = new Impostos($tabelas);
$espelho = new EspelhoPonto(new Calendario(), $tabelas['jornada']);
$regras = new RegrasFerias(new Calendario());
$folha = new CalculadoraFolha($impostos);
$hoje = new DateTimeImmutable('2026-12-30');

teste('inss: progressivo e teto', function () use ($impostos) {
    igual(121.58, $impostos->inss(1621.00, '2026-05-01'));
    igual(988.09, $impostos->inss(8475.55, '2026-05-01'));
    igual(988.09, $impostos->inss(30000, '2026-05-01'));
});
teste('irrf: isenção, faixa de redução e tabela cheia', function () use ($impostos) {
    igual(0.0, $impostos->irrf(5000, $impostos->inss(5000, '2026-05-01'), 0, '2026-05-01'));
    // 6000 - INSS 641,51 = 5358,49; 27,5% - 908,73 = 564,85; redução 978,62 - 798,87 = 179,75
    igual(641.51, $impostos->inss(6000, '2026-05-01'));
    igual(385.10, $impostos->irrf(6000, 641.51, 0, '2026-05-01'));
    // acima de 7350 não há redução
    igual(round((10000 - 988.09) * 0.275 - 908.73, 2), $impostos->irrf(10000, 988.09, 0, '2026-05-01'));
});
teste('impostos: avisa quando não há tabela para o ano', function () use ($impostos) {
    igual(null, $impostos->aviso('2026-06-01'));
    igual(true, strpos((string) $impostos->aviso('2027-01-01'), 'INSS') !== false);
});
teste('calendário: feriados fixos e Sexta-feira Santa', function () {
    $c = new Calendario();
    igual('Sexta-feira Santa', $c->feriado(new DateTimeImmutable('2027-03-26')));
    igual('Natal', $c->feriado(new DateTimeImmutable('2026-12-25')));
    igual(false, $c->diaUtil(new DateTimeImmutable('2027-01-02')));
});
teste('jornada: 44h, 42h e 40h por vigência', function () use ($espelho) {
    igual(528, $espelho->minutosDiarios(44, '2026-12-15'));
    igual(504, $espelho->minutosDiarios(44, '2026-12-16'));
    igual(480, $espelho->minutosDiarios(44, '2027-12-16'));
    igual(360, $espelho->minutosDiarios(30, '2027-12-16'));
});
teste('ponto: sequência e horas trabalhadas', function () {
    $r = RegistroPonto::deLinha(['usuario_id' => 1, 'data' => '2026-12-01']);
    igual('entrada', $r->proximaMarcacao());
    $r->entrada = '2026-12-01 08:00:59';
    igual('saida_intervalo', $r->proximaMarcacao());
    igual(0, $r->minutosTrabalhados());
    $r->saida_intervalo = '2026-12-01 12:00:00';
    igual(240, $r->minutosTrabalhados());
    $r->retorno_intervalo = '2026-12-01 13:00:00';
    $r->saida = '2026-12-01 17:30:01';
    igual(510, $r->minutosTrabalhados());
    igual(null, $r->proximaMarcacao());
});
teste('espelho: saldo, tolerância, falta e incompleto', function () use ($espelho) {
    $dia = static function (string $d, string $saida = null) {
        return RegistroPonto::deLinha(['usuario_id' => 1, 'data' => $d, 'entrada' => "$d 08:00:00",
            'saida_intervalo' => "$d 12:00:00", 'retorno_intervalo' => "$d 13:00:00", 'saida' => $saida]);
    };
    $r = $espelho->mensal('2026-12', [
        '2026-12-21' => $dia('2026-12-21', '2026-12-21 17:29:00'), // +5 min: tolerado
        '2026-12-22' => $dia('2026-12-22', '2026-12-22 18:24:00'), // +60
        '2026-12-23' => $dia('2026-12-23'),                        // incompleto
    ], [], 44, '2026-12-21', new DateTimeImmutable('2026-12-28'));
    $por = array_column($r['dias'], null, 'data');
    igual(0, $por['2026-12-21']['saldo']);
    igual(60, $por['2026-12-22']['saldo']);
    igual('Incompleto', $por['2026-12-23']['situacao']);
    igual(null, $por['2026-12-23']['saldo']);
    igual('Falta', $por['2026-12-24']['situacao']);
    igual(0, $por['2026-12-25']['previsto']);
    igual(1, $r['totais']['faltas']);
    igual(60 - 504, $r['totais']['saldo']);
});
teste('ajuste: ordem, virada de dia e futuro', function () {
    $agora = new DateTimeImmutable('2026-12-30 12:00');
    $h = ['entrada' => '22:00', 'saida_intervalo' => '02:00', 'retorno_intervalo' => '03:00', 'saida' => '06:00'];
    igual('2026-12-02 06:00:00', AjustePonto::montar('2026-12-01', $h, $agora)['saida']);
    $vazio = ['saida_intervalo' => '', 'retorno_intervalo' => ''];
    recusa(function () use ($agora) {
        AjustePonto::montar('2026-12-01', ['entrada' => '', 'saida_intervalo' => '12:00', 'retorno_intervalo' => '', 'saida' => ''], $agora);
    }, 'em ordem');
    recusa(function () use ($agora, $vazio) {
        AjustePonto::montar('2026-12-01', ['entrada' => '18:00'] + $vazio + ['saida' => '17:00'], $agora);
    }, '16 horas');
    recusa(function () use ($agora, $vazio) {
        AjustePonto::montar('2026-12-30', ['entrada' => '13:00'] + $vazio + ['saida' => ''], $agora);
    }, 'futuro');
});
teste('férias: direito por faltas', function () use ($regras) {
    igual([30, 24, 18, 12, 0], array_map([$regras, 'diasDeDireito'], [5, 6, 15, 24, 33]));
});
teste('férias: períodos aquisitivos', function () use ($regras, $hoje) {
    $p = $regras->periodos('2024-03-04', [], $hoje);
    igual(3, count($p));
    igual([true, true, false], array_column($p, 'completo'));
    igual('2026-03-03', $p[0]['concessivo_fim']);
    igual(true, $p[0]['vencido']);
    $q = $regras->periodos('2024-03-04', [], $hoje, '2025-03-03');
    igual([0, 30], [$q[0]['saldo'], $q[1]['saldo']], 'quitadas');
    igual(false, $q[0]['vencido']);
});
teste('férias: regras da solicitação', function () use ($regras, $hoje) {
    $pedir = static function (string $inicio, int $dias, int $abono = 0, array $antes = [], string $admissao = '2025-01-06') use ($regras, $hoje) {
        return $regras->validar($admissao, $antes, $inicio, $dias, $abono, $hoje);
    };
    // 2027-03-01 é segunda-feira
    igual('2027-03-30', $pedir('2027-03-01', 30)['fim']);
    igual('2025-01-06', $pedir('2027-03-01', 20, 10)['periodo_inicio']);
    recusa(function () use ($pedir) { $pedir('2027-01-11', 30); }, '30 dias de antecedência');
    recusa(function () use ($pedir) { $pedir('2027-03-04', 30); }, 'não podem começar'); // quinta
    recusa(function () use ($pedir) { $pedir('2027-04-19', 30); }, 'não podem começar'); // Tiradentes na quarta
    recusa(function () use ($pedir) { $pedir('2027-03-01', 4); }, 'pelo menos 5');
    recusa(function () use ($pedir) { $pedir('2027-03-01', 27); }, 'nenhum período');
    recusa(function () use ($pedir) { $pedir('2027-03-01', 20, 11); }, '1/3');
    recusa(function () use ($pedir) { $pedir('2027-03-01', 30, 0, [], '2026-06-01'); }, 'período aquisitivo');
    $parte = ['periodo_inicio' => '2025-01-06', 'status' => 'aprovada', 'faltas' => 0, 'abono_dias' => 0,
        'inicio' => '2027-03-01', 'fim' => '2027-03-10', 'dias' => 10];
    recusa(function () use ($pedir, $parte) { $pedir('2027-03-08', 14, 0, [$parte]); }, 'sobrepõem');
    recusa(function () use ($pedir, $parte) { $pedir('2027-05-03', 10, 0, [$parte]); }, '14 dias');
    igual('2027-05-16', $pedir('2027-05-03', 14, 0, [$parte])['fim']);
});
teste('recibo de férias: terço e abono isento', function () use ($folha) {
    $r = $folha->reciboFerias(3000, 0, '2026-12-07', 20, 10);
    igual(4000.0 + 0.0, $r['bruto']);
    $itens = array_column($r['itens'], null, 'descricao');
    igual(2000.0, $itens['Férias']['provento']);
    igual(1000.0, $itens['Abono pecuniário']['provento']);
    igual((new Impostos(require RAIZ . '/config/tabelas.php'))->inss(2666.67, '2026-12-07'), $itens['INSS']['desconto']);
});
teste('holerite: proporcional a admissão e férias', function () use ($folha) {
    igual(3000.0, $folha->holerite(3000, 0, '2026-11', '2020-01-01', [])['bruto']);
    igual(1600.0, $folha->holerite(3000, 0, '2026-11', '2026-11-15', [])['bruto']);
    igual(2000.0, $folha->holerite(3000, 0, '2026-11', '2020-01-01', [['2026-11-02', '2026-11-11']])['bruto']);
    igual(0.0, $folha->holerite(3000, 0, '2027-02', '2020-01-01', [['2027-01-25', '2027-03-05']])['bruto']);
});
teste('cpf', function () {
    igual(true, Documento::cpfValido('529.982.247-25'));
    igual(false, Documento::cpfValido('111.111.111-11'));
    igual(false, Documento::cpfValido('000.000.000-00'));
});
teste('url: subpasta, raiz, https, proxy e host malicioso', function () {
    $base = ['HTTP_HOST' => 'localhost', 'SCRIPT_NAME' => '/PayrpollPro/public/index.php', 'REQUEST_URI' => '/PayrpollPro/ponto'];
    igual('http://localhost/PayrpollPro', UrlDetector::detectar($base)['url']);
    igual('https://app.exemplo.com', UrlDetector::detectar(['HTTP_HOST' => 'app.exemplo.com', 'HTTPS' => 'on',
        'SCRIPT_NAME' => '/index.php', 'REQUEST_URI' => '/ponto'])['url']);
    $proxy = $base + ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_PROTO' => 'https'];
    igual('http://localhost/PayrpollPro', UrlDetector::detectar($proxy)['url'], 'proxy não confiável');
    igual('https://localhost/PayrpollPro', UrlDetector::detectar($proxy, ['proxies' => ['10.0.0.1']])['url']);
    igual('http://site.com/PayrpollPro', UrlDetector::detectar(['HTTP_HOST' => 'mau.com'] + $base, ['hosts' => ['site.com']])['url']);
    igual('http://localhost/PayrpollPro', UrlDetector::detectar(['HTTP_HOST' => 'a"><script>'] + $base)['url']);
    igual(['local', 'homologacao', 'producao'], array_map([UrlDetector::class, 'ambiente'], ['localhost', 'hml.empresa.com', 'empresa.com']));
});

$filtro = $argv[1] ?? '';
$falhas = 0;
$total = 0;
foreach ($testes as $nome => $corpo) {
    if ($filtro !== '' && mb_stripos($nome, $filtro) === false) {
        continue;
    }
    $total++;
    try {
        $corpo();
        echo "ok    $nome\n";
    } catch (Throwable $e) {
        $falhas++;
        echo "FALHA $nome: {$e->getMessage()}\n";
    }
}
echo "\n" . ($total - $falhas) . "/$total passaram\n";
exit($falhas ? 1 : 0);
