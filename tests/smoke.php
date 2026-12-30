<?php
/**
 * Teste de ponta a ponta contra o Apache local:
 *   php tests/smoke.php [http://localhost/PayrpollPro]
 *
 * Troca o .env temporariamente para usar o banco payrollpro_teste (recriado a
 * cada execução) e restaura o original no final. Não rode em produção.
 */

require dirname(__DIR__) . '/config/geral.php';

use App\Core\Database;
use App\Core\Env;
use App\Services\Calendario;

if (Env::get('APP_ENV') === 'producao') {
    exit("Não rode o teste em produção.\n");
}

$base = rtrim($argv[1] ?? 'http://localhost/PayrpollPro', '/');
$envArquivo = RAIZ . '/.env';
$envCopia = RAIZ . '/.env.bak-teste';
if (is_file($envCopia)) {
    exit("Existe um .env.bak-teste de uma execução interrompida: restaure-o para .env antes.\n");
}
$original = is_file($envArquivo) ? file_get_contents($envArquivo) : null;
if ($original !== null) {
    copy($envArquivo, $envCopia);
}
register_shutdown_function(static function () use ($original, $envArquivo, $envCopia) {
    if ($original === null) {
        @unlink($envArquivo);
    } else {
        file_put_contents($envArquivo, $original);
        @unlink($envCopia);
    }
});

$config = [];
foreach (['DB_HOST', 'DB_PORT', 'DB_USER', 'DB_PASS'] as $chave) {
    $config[] = "$chave=" . Env::get($chave);
}
$config[] = 'DB_NAME=payrollpro_teste';
$config[] = 'PONTO_INTERVALO_MINIMO=0';
file_put_contents($envArquivo, implode("\n", $config) . "\n");
Env::carregar($envArquivo);

exec(escapeshellarg(PHP_BINARY) . ' -d display_startup_errors=0 ' . escapeshellarg(RAIZ . '/bin/instalar.php') . ' --recriar --demo', $saida, $codigo);
if ($codigo !== 0) {
    exit("Falha ao instalar o banco de teste:\n" . implode("\n", $saida) . "\n");
}
$db = new Database();

/** Cliente HTTP com cookies, sem seguir redirecionamentos. */
class Navegador
{
    private $base;
    private $curl;
    public $status;
    public $corpo;
    public $local;
    public $cabecalhos;

    public function __construct(string $base)
    {
        $this->base = $base;
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
            CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 20]);
    }

    public function get(string $caminho, array $cabecalhos = []): self
    {
        curl_setopt_array($this->curl, [CURLOPT_HTTPGET => true, CURLOPT_HTTPHEADER => $cabecalhos]);

        return $this->enviar($caminho);
    }

    public function post(string $caminho, array $dados, bool $comToken = true): self
    {
        if ($comToken) {
            $dados['_token'] = $this->token();
        }
        curl_setopt_array($this->curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($dados), CURLOPT_HTTPHEADER => []]);

        return $this->enviar($caminho);
    }

    public function token(): string
    {
        preg_match('/name="_token" value="([0-9a-f]+)"/', (string) $this->corpo, $m);
        if (!$m) {
            $this->get('login');
            if ($this->status === 303) {
                $this->get('painel');
            }
            preg_match('/name="_token" value="([0-9a-f]+)"/', (string) $this->corpo, $m);
        }

        return $m[1] ?? '';
    }

    /** POST seguido do GET da página para onde o sistema mandou. */
    public function acao(string $caminho, array $dados): self
    {
        $this->post($caminho, $dados);
        if ($this->status === 303) {
            $this->get(ltrim(substr($this->local, strlen($this->base)), '/'));
        }

        return $this;
    }

    public function entrar(string $login, string $senha): self
    {
        $this->get('login');

        return $this->post('login', ['login' => $login, 'senha' => $senha]);
    }

    public function tem(string $trecho): bool
    {
        return mb_strpos((string) $this->corpo, $trecho) !== false;
    }

    private function enviar(string $caminho): self
    {
        curl_setopt($this->curl, CURLOPT_URL, $this->base . '/' . ltrim($caminho, '/'));
        $resposta = curl_exec($this->curl);
        if ($resposta === false) {
            throw new RuntimeException('Servidor indisponível: ' . curl_error($this->curl));
        }
        $tamanho = curl_getinfo($this->curl, CURLINFO_HEADER_SIZE);
        $this->status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->cabecalhos = substr($resposta, 0, $tamanho);
        $this->corpo = substr($resposta, $tamanho);
        $this->local = preg_match('/^Location:\s*(\S+)/mi', $this->cabecalhos, $m) ? $m[1] : null;

        return $this;
    }
}

$falhas = 0;
$total = 0;
function confere(string $nome, bool $ok, string $detalhe = ''): void
{
    global $falhas, $total;
    $total++;
    if (!$ok) {
        $falhas++;
        echo "FALHA $nome $detalhe\n";
    } else {
        echo "ok    $nome\n";
    }
}

$anonimo = new Navegador($base);
foreach (['', 'servicos', 'sobre', 'login'] as $pagina) {
    $anonimo->get($pagina);
    confere("página pública /$pagina", $anonimo->status === 200 && $anonimo->tem('PayrollPro') && !$anonimo->tem('Warning'), (string) $anonimo->status);
}
confere('links usam a URL detectada', $anonimo->get('')->tem('href="' . $base . '/servicos"'));
foreach (['css/app.css', 'js/app.js', 'img/logo.png', 'img/fundo.jpg', 'fonts/poppins-regular-webfont.woff2'] as $arquivo) {
    confere("asset $arquivo", $anonimo->get("assets/$arquivo")->status === 200);
}
foreach (['.env', '.env.bak-teste', '.env.example', 'app/Core/App.php', 'app/', 'config/geral.php', 'config/tabelas.php',
    'database/schema.sql', 'bin/instalar.php', 'tests/unit.php', 'storage/logs/app.log', '.git/config', '.gitignore', 'CLAUDE.md', 'README.md'] as $segredo) {
    $anonimo->get($segredo);
    confere("bloqueado /$segredo", in_array($anonimo->status, [403, 404], true)
        && !$anonimo->tem('<?php') && !$anonimo->tem('DB_NAME=') && !$anonimo->tem('CREATE TABLE') && !$anonimo->tem('[core]'), (string) $anonimo->status);
}
confere('URL antiga redireciona', $anonimo->get('login.html')->status === 301 && $anonimo->local === "$base/login");
confere('barra final redireciona', $anonimo->get('sobre/')->status === 301 && $anonimo->local === "$base/sobre");
confere('404', $anonimo->get('nao-existe')->status === 404);
foreach (['painel', 'ponto', 'ferias', 'holerites', 'rh/funcionarios'] as $pagina) {
    confere("anônimo não acessa /$pagina", $anonimo->get($pagina)->status === 303 && $anonimo->local === "$base/login");
}
confere('POST sem CSRF é recusado', $anonimo->post('login', ['login' => 'x', 'senha' => 'y'], false)->status === 403 && $anonimo->tem('sessão expirou'));
confere('senha errada', $anonimo->entrar('529.982.247-25', 'errada123')->status === 422 && $anonimo->tem('incorretos'));
for ($i = 0; $i < 5; $i++) {
    $anonimo->entrar('ninguem@demo.local', 'errada123');
}
confere('bloqueio após 5 tentativas', $anonimo->entrar('ninguem@demo.local', 'errada123')->tem('Muitas tentativas'));

// ---------- Funcionário ----------
$func = new Navegador($base);
$func->entrar('529.982.247-25', 'Demo@2026');
confere('login funcionário', $func->status === 303 && $func->local === "$base/painel");
confere('cookie HttpOnly/SameSite', (bool) preg_match('/payrollpro=.*HttpOnly; SameSite=Lax/i', $func->cabecalhos));
confere('painel', $func->get('painel')->status === 200 && $func->tem('Bruno'));
confere('funcionário não vê RH', $func->get('rh/funcionarios')->status === 403 && $func->get('rh/folha')->status === 403);

$func->get('ponto');
foreach (['entrada' => 'Entrada registrada', 'saida_intervalo' => 'Saída para intervalo registrada',
    'retorno_intervalo' => 'Retorno do intervalo registrada', 'saida' => 'Saída registrada'] as $marcacao => $texto) {
    $func->acao('ponto', ['marcacao' => $marcacao]);
    confere("ponto: $marcacao", $func->tem($texto));
    if ($marcacao === 'entrada') {
        confere('ponto: repetição recusada', $func->acao('ponto', ['marcacao' => 'entrada'])->tem('já foi registrada'));
    }
}
confere('ponto: jornada completa', $func->tem('concluída') && $func->acao('ponto', ['marcacao' => 'entrada'])->tem('já está completa'));
$linhas = $db->todos('SELECT * FROM registros_ponto WHERE data = CURDATE()');
confere('ponto: um registro no dia', count($linhas) === 1 && $linhas[0]['saida'] !== null);
confere('espelho do mês', $func->get('ponto/espelho')->status === 200 && $func->tem('Trabalhado'));

$calendario = new Calendario();
$inicio = new DateTimeImmutable('today +45 days');
while ((int) $inicio->format('N') !== 1 || !$calendario->diaUtil($inicio->modify('+1 day')) || !$calendario->diaUtil($inicio->modify('+2 days'))
    || !$calendario->diaUtil($inicio)) {
    $inicio = $inicio->modify('+1 day');
}
$quinta = $inicio->modify('+3 days')->format('Y-m-d');
$func->get('ferias');
confere('férias: início na quinta recusado', $func->acao('ferias', ['inicio' => $quinta, 'dias' => '14', 'abono' => '0'])->tem('não podem começar'));
$func->acao('ferias', ['inicio' => $inicio->format('Y-m-d'), 'dias' => '20', 'abono' => '10']);
confere('férias: solicitação', $func->tem('Solicitação enviada'));
$feriasId = (int) $db->um('SELECT MAX(id) AS id FROM ferias')['id'];
confere('férias: demonstrativo (simulação)', $func->get("ferias/$feriasId/demonstrativo")->status === 200
    && $func->tem('Simulação') && $func->tem('Abono pecuniário'));

// ---------- RH ----------
$rh = new Navegador($base);
$rh->entrar('111.444.777-35', 'Demo@2026');
confere('login RH', $rh->status === 303);
foreach (['painel', 'rh/funcionarios', 'rh/funcionarios/novo', 'rh/ferias', 'rh/folha', 'rh/ponto/2', 'rh/ponto/2/ajustar', 'holerites', 'conta/senha'] as $pagina) {
    $rh->get($pagina);
    confere("RH abre /$pagina", $rh->status === 200 && !$rh->tem('<b>Warning') && !$rh->tem('<b>Notice'), (string) $rh->status);
}
$rh->get('rh/ferias');
confere('RH aprova férias', $rh->acao("rh/ferias/$feriasId/decidir", ['decisao' => 'aprovar', 'faltas' => '0'])->tem('Decisão registrada'));
confere('férias aprovadas aparecem', $func->get('ferias')->tem('etiqueta--aprovada'));

$novo = ['nome' => 'Carla <script>alert(1)</script>', 'cpf' => '123.456.789-00', 'email' => 'carla@demo.local', 'cargo' => 'Designer',
    'salario' => '7.500,50', 'dependentes' => '0', 'jornada_semanal' => '40', 'admissao' => date('Y-m-d', strtotime('-40 days')),
    'controle_ponto_desde' => date('Y-m-d'), 'ferias_quitadas_ate' => '', 'perfil' => 'funcionario', 'senha' => 'Provisoria1'];
$rh->get('rh/funcionarios/novo');
confere('cadastro: CPF inválido', $rh->post('rh/funcionarios/novo', $novo)->status === 422 && $rh->tem('CPF inválido'));
$novo['cpf'] = '390.533.447-05';
confere('cadastro de funcionário', $rh->acao('rh/funcionarios/novo', $novo)->tem('Cadastro salvo'));
confere('saída HTML escapada', $rh->tem('&lt;script&gt;') && !$rh->tem('<script>alert'));
$carlaId = (int) $db->um("SELECT id FROM usuarios WHERE email = 'carla@demo.local'")['id'];
confere('salário brasileiro interpretado', (float) $db->um('SELECT salario FROM usuarios WHERE id = ?', [$carlaId])['salario'] === 7500.50);
$rh->get("rh/funcionarios/$carlaId/editar");
confere('edição', $rh->acao("rh/funcionarios/$carlaId/editar", ['cargo' => 'Designer Sênior', 'senha' => ''] + $novo)->tem('Designer Sênior'));

$carla = new Navegador($base);
$carla->entrar('carla@demo.local', 'Provisoria1');
confere('senha provisória força troca', $carla->get('painel')->status === 303 && $carla->local === "$base/conta/senha");
$carla->get('conta/senha');
confere('troca de senha', $carla->acao('conta/senha', ['atual' => 'Provisoria1', 'nova' => 'NovaSenha9', 'confirmacao' => 'NovaSenha9'])->tem('Senha alterada'));
confere('não vê demonstrativo alheio', $carla->get("ferias/$feriasId/demonstrativo")->status === 404);
confere('não cancela férias alheias', $carla->acao("ferias/$feriasId/cancelar", [])->tem('Só é possível cancelar'));

$ontem = (new DateTimeImmutable('yesterday'))->format('Y-m-d');
$ajuste = ['data' => $ontem, 'entrada' => '09:00', 'saida_intervalo' => '12:00', 'retorno_intervalo' => '13:00', 'saida' => '18:00', 'motivo' => 'Esqueceu de marcar'];
$rh->get('rh/ponto/2/ajustar');
confere('ajuste de ponto com auditoria', $rh->acao('rh/ponto/2/ajustar', $ajuste)->tem('registrado na auditoria') && $rh->tem('Esqueceu de marcar'));
confere('auditoria gravada', (int) $db->um('SELECT COUNT(*) AS n FROM ajustes_ponto')['n'] === 1);
$rh->get('rh/ponto/1/ajustar');
confere('RH não ajusta o próprio ponto', $rh->post('rh/ponto/1/ajustar', $ajuste)->status === 422);

$mes = date('Y-m');
$rh->get('rh/folha');
confere('gera folha', $rh->acao('rh/folha', ['mes' => $mes])->tem('holerite(s) gerado(s)'));
$holerite = (int) $db->um('SELECT id FROM holerites WHERE usuario_id = 2')['id'];
confere('funcionário vê o holerite', $func->get("holerites/$holerite")->status === 200 && $func->tem('Líquido a receber'));
confere('outro funcionário não vê', $carla->get("holerites/$holerite")->status === 404);

$rh->get('rh/funcionarios');
$rh->acao("rh/funcionarios/$carlaId/status", []);
confere('desativação derruba a sessão', $carla->get('painel')->status === 303 && $carla->local === "$base/login");
confere('desativado não entra', $carla->entrar('carla@demo.local', 'NovaSenha9')->status === 422);

$func->get('painel');
$func->post('logout', []);
confere('logout', $func->status === 303 && $func->get('painel')->status === 303);

$log = RAIZ . '/storage/logs/app.log';
confere('sem erros no log', !is_file($log) || filesize($log) === 0, is_file($log) ? file_get_contents($log) : '');

echo "\n" . ($total - $falhas) . "/$total passaram\n";
exit($falhas ? 1 : 0);
