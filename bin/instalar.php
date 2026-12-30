<?php
/**
 * Cria o banco e o primeiro acesso.
 *
 *   php bin/instalar.php --demo
 *   php bin/instalar.php --admin-nome="Nome" --admin-email=a@b.com --admin-cpf=00000000000 [--admin-senha=...]
 *   php bin/instalar.php --migrar=payrollpro   (importa usuários e ponto da versão antiga; só lê a origem)
 *   --recriar  apaga e recria o banco (apenas bancos terminados em _teste)
 */

if (PHP_SAPI !== 'cli') {
    exit('Somente via linha de comando.');
}

require dirname(__DIR__) . '/config/geral.php';

use App\Core\Database;
use App\Core\Env;
use App\Models\RegistroPonto;
use App\Models\Usuario;
use App\Repositories\PontoRepository;
use App\Repositories\UsuarioRepository;
use App\Services\AuthService;
use App\Services\Calendario;
use App\Services\Documento;

$opcoes = getopt('', ['demo', 'recriar', 'migrar:', 'admin-nome:', 'admin-email:', 'admin-cpf:', 'admin-senha:']);

try {
    $banco = Env::get('DB_NAME', 'payrollpro_v2');
    if (!preg_match('/^\w+$/', $banco)) {
        throw new RuntimeException('DB_NAME inválido.');
    }
    $servidor = Database::conectar(null);
    if (isset($opcoes['recriar'])) {
        if (substr($banco, -6) !== '_teste') {
            throw new RuntimeException('--recriar só é permitido em bancos terminados em _teste.');
        }
        $servidor->exec("DROP DATABASE IF EXISTS `$banco`");
    }
    $origem = $opcoes['migrar'] ?? null;
    if ($origem !== null && (!preg_match('/^\w+$/', $origem) || strcasecmp($origem, $banco) === 0)) {
        throw new RuntimeException('Banco de origem inválido (precisa ser diferente do DB_NAME).');
    }
    $servidor->exec("CREATE DATABASE IF NOT EXISTS `$banco` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $db = new Database();
    foreach (array_filter(array_map('trim', explode(';', file_get_contents(RAIZ . '/database/schema.sql')))) as $sql) {
        $db->pdo()->exec($sql);
    }
    echo "Banco '$banco' pronto.\n";

    $usuarios = new UsuarioRepository($db);
    $pontos = new PontoRepository($db);
    $hoje = new DateTimeImmutable('today');

    if (isset($opcoes['demo'])) {
        if (Env::get('APP_ENV') === 'producao') {
            throw new RuntimeException('Dados de demonstração não são permitidos em produção.');
        }
        criarDemo($usuarios, $pontos, $hoje);
    } elseif (isset($opcoes['admin-cpf'])) {
        criarAdmin($usuarios, $opcoes, $hoje);
    }

    if ($origem !== null) {
        migrar($db, $usuarios, $origem, $hoje);
    }

    if (!$usuarios->todos()) {
        echo "Nenhum usuário. Rode com --demo ou com --admin-nome, --admin-email e --admin-cpf.\n";
    }
} catch (Throwable $erro) {
    fwrite(STDERR, 'Erro: ' . $erro->getMessage() . "\n");
    exit(1);
}

function novoUsuario(array $campos): Usuario
{
    $u = new Usuario();
    foreach ($campos as $nome => $valor) {
        $u->$nome = $valor;
    }

    return $u;
}

function criarAdmin(UsuarioRepository $usuarios, array $opcoes, DateTimeImmutable $hoje): void
{
    $cpf = Documento::somenteDigitos($opcoes['admin-cpf']);
    $email = mb_strtolower($opcoes['admin-email'] ?? '');
    if (!Documento::cpfValido($cpf) || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($opcoes['admin-nome'])) {
        throw new RuntimeException('Informe --admin-nome, --admin-email e um --admin-cpf válido.');
    }
    if ($usuarios->porLogin($cpf) || $usuarios->porLogin($email)) {
        echo "Administrador já existe; nada alterado.\n";

        return;
    }
    $senha = $opcoes['admin-senha'] ?? 'Pp' . bin2hex(random_bytes(6)) . '7';
    AuthService::validarSenha($senha);
    $usuarios->salvar(novoUsuario([
        'nome' => $opcoes['admin-nome'], 'cpf' => $cpf, 'email' => $email, 'perfil' => 'rh', 'cargo' => 'RH',
        'senhaHash' => password_hash($senha, PASSWORD_DEFAULT), 'trocarSenha' => !isset($opcoes['admin-senha']),
        'admissao' => $hoje->format('Y-m-d'), 'pontoDesde' => $hoje->format('Y-m-d'), 'jornadaSemanal' => 42,
    ]));
    echo "Administrador criado." . (isset($opcoes['admin-senha']) ? '' : " Senha provisória: $senha") . "\n";
}

function criarDemo(UsuarioRepository $usuarios, PontoRepository $pontos, DateTimeImmutable $hoje): void
{
    $calendario = new Calendario();
    $dias = [];
    for ($d = $hoje->modify('-1 day'); count($dias) < 12; $d = $d->modify('-1 day')) {
        if ($calendario->diaUtil($d)) {
            array_unshift($dias, $d);
        }
    }
    $senha = password_hash('Demo@2026', PASSWORD_DEFAULT);
    $contas = [
        ['Ana Souza (demo)', '11144477735', 'rh@demo.local', 'rh', 'Analista de RH', 6200.00, 0, '2025-02-03'],
        ['Bruno Lima (demo)', '52998224725', 'funcionario@demo.local', 'funcionario', 'Desenvolvedor', 5400.00, 1, '2024-03-04'],
    ];
    foreach ($contas as [$nome, $cpf, $email, $perfil, $cargo, $salario, $dependentes, $admissao]) {
        // Bruno: o primeiro período já foi gozado antes de o sistema existir.
        $quitadas = $perfil === 'funcionario' ? '2025-03-03' : null;
        if ($usuarios->porLogin($email) || $usuarios->porLogin($cpf)) {
            continue;
        }
        $id = $usuarios->salvar(novoUsuario([
            'nome' => $nome, 'cpf' => $cpf, 'email' => $email, 'perfil' => $perfil, 'cargo' => $cargo,
            'salario' => $salario, 'dependentes' => $dependentes, 'admissao' => $admissao, 'jornadaSemanal' => 44,
            'pontoDesde' => $dias[0]->format('Y-m-d'), 'senhaHash' => $senha, 'feriasQuitadasAte' => $quitadas,
        ]));
        foreach ($dias as $i => $dia) {
            $data = $dia->format('Y-m-d');
            $pontos->salvar(RegistroPonto::deLinha([
                'usuario_id' => $id, 'data' => $data,
                'entrada' => sprintf('%s 08:%02d:00', $data, $i % 4),
                'saida_intervalo' => "$data 12:00:00",
                'retorno_intervalo' => "$data 13:00:00",
                'saida' => sprintf('%s 17:%02d:00', $data, 20 + ($i * 7) % 30),
            ]));
        }
    }
    echo "Demonstração (senha Demo@2026):\n  RH:          111.444.777-35\n  Funcionário: 529.982.247-25\n";
}

function migrar(Database $db, UsuarioRepository $usuarios, string $origem, DateTimeImmutable $hoje): void
{
    $antigos = $db->todos("SELECT id, nome, email FROM `$origem`.usuarios");
    $novos = 0;
    $dias = 0;
    $ignorados = 0;
    foreach ($antigos as $antigo) {
        $email = mb_strtolower($antigo['email']);
        $u = $usuarios->porLogin($email);
        if (!$u) {
            // Entra inativo e sem senha: o RH completa o cadastro e ativa.
            $usuarios->salvar($u = novoUsuario([
                'nome' => $antigo['nome'], 'cpf' => null, 'email' => $email, 'ativo' => false,
                'admissao' => $hoje->format('Y-m-d'), 'pontoDesde' => $hoje->format('Y-m-d'),
            ]));
            $novos++;
        }
        $linhas = $db->todos(
            "SELECT data_entrada, entrada, saida_intervalo, retorno_intervalo, saida FROM `$origem`.ponto WHERE usuario_id = ? ORDER BY id",
            [$antigo['id']]
        );
        foreach ($linhas as $linha) {
            $valores = [$u->id, $linha['data_entrada']];
            $anterior = null;
            foreach (array_keys(RegistroPonto::MARCACOES) as $campo) {
                if ($linha[$campo] === null) {
                    $valores[] = null;
                    continue;
                }
                $momento = new DateTimeImmutable($linha['data_entrada'] . ' ' . $linha[$campo]);
                if ($anterior && $momento < $anterior) {
                    $momento = $momento->modify('+1 day');
                }
                $anterior = $momento;
                $valores[] = $momento->format('Y-m-d H:i:s');
            }
            // A versão antiga permitia vários registros no mesmo dia; fica o primeiro.
            $inseridos = $db->executar(
                'INSERT IGNORE INTO registros_ponto (usuario_id, data, entrada, saida_intervalo, retorno_intervalo, saida) VALUES (?, ?, ?, ?, ?, ?)',
                $valores
            )->rowCount();
            $inseridos ? $dias++ : $ignorados++;
        }
    }
    echo "Migração: $novos usuário(s) (inativos), $dias dia(s) de ponto importado(s), $ignorados já existente(s) ou repetido(s).\n";
}
