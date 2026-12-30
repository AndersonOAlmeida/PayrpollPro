<?php

namespace App\Core;

use App\Repositories\FeriasRepository;
use App\Repositories\HoleriteRepository;
use App\Repositories\PontoRepository;
use App\Repositories\UsuarioRepository;
use App\Services\AuthService;
use App\Services\CalculadoraFolha;
use App\Services\Calendario;
use App\Services\EspelhoPonto;
use App\Services\FeriasService;
use App\Services\FolhaService;
use App\Services\FuncionarioService;
use App\Services\Impostos;
use App\Services\PontoService;
use App\Services\RegrasFerias;

/** Monta as dependências, aplica segurança e despacha a requisição. */
class App
{
    public $db;
    public $sessao;
    public $view;
    public $agora;
    public $usuarios;
    public $pontos;
    public $ferias;
    public $holerites;
    public $auth;
    public $pontoService;
    public $feriasService;
    public $folhaService;
    public $funcionarioService;
    public $espelho;
    public $calculadora;

    public function __construct()
    {
        $tabelas = require RAIZ . '/config/tabelas.php';
        $calendario = new Calendario();

        $this->db = new Database();
        $this->sessao = new Session();
        $this->view = new View();
        $this->agora = new \DateTimeImmutable();
        $this->usuarios = new UsuarioRepository($this->db);
        $this->pontos = new PontoRepository($this->db);
        $this->ferias = new FeriasRepository($this->db);
        $this->holerites = new HoleriteRepository($this->db);
        $this->auth = new AuthService($this->db, $this->usuarios, $this->sessao);
        $this->espelho = new EspelhoPonto($calendario, $tabelas['jornada']);
        $this->calculadora = new CalculadoraFolha(new Impostos($tabelas));
        $this->pontoService = new PontoService(
            $this->db,
            $this->pontos,
            $this->usuarios,
            (int) Env::get('PONTO_INTERVALO_MINIMO', '60')
        );
        $this->feriasService = new FeriasService($this->db, $this->ferias, $this->usuarios, new RegrasFerias($calendario));
        $this->folhaService = new FolhaService($this->usuarios, $this->ferias, $this->holerites, $this->calculadora);
        $this->funcionarioService = new FuncionarioService($this->usuarios);
    }

    public function tratar(Request $request): Response
    {
        $antigas = [
            '/index.php' => '', '/login.html' => 'login', '/Servicos.html' => 'servicos', '/Sobre-Nos.html' => 'sobre',
            '/regponto.php' => 'ponto', '/requerimento.html' => 'ferias', '/demonstrativo.html' => 'ferias',
        ];
        if (isset($antigas[$request->caminho()])) {
            return Response::redirecionar(url($antigas[$request->caminho()]), 301);
        }
        if ($request->caminho() !== '/' && substr($request->caminho(), -1) === '/' && $request->metodo() === 'GET') {
            return Response::redirecionar(url(trim($request->caminho(), '/')), 301);
        }

        $router = new Router();
        (require RAIZ . '/config/rotas.php')($router);
        $rota = $router->resolver($request->metodo(), $request->caminho());

        $this->sessao->iniciar();
        $usuario = $this->auth->usuario();

        if ($request->metodo() === 'POST' && !hash_equals($this->sessao->csrf(), $request->input('_token'))) {
            throw new HttpException(403, 'Sua sessão expirou. Volte, atualize a página e tente novamente.');
        }
        if ($rota['acesso'] !== 'publico') {
            if (!$usuario) {
                $this->sessao->flash('aviso', 'Entre na sua conta para continuar.');

                return Response::redirecionar(url('login'));
            }
            if ($rota['acesso'] === 'rh' && !$usuario->ehRh()) {
                throw new HttpException(403);
            }
            if ($usuario->trocarSenha && !in_array($request->caminho(), ['/conta/senha', '/logout'], true)) {
                return Response::redirecionar(url('conta/senha'));
            }
        }

        $this->view->compartilhar('usuario', $usuario);
        $this->view->compartilhar('csrf', $this->sessao->csrf());
        $this->view->compartilhar('rota', $request->caminho());

        [$classe, $metodo] = $rota['acao'];

        return (new $classe($this, $request))->$metodo(...$rota['parametros']);
    }

    /** Página de erro (usada também quando o banco está fora do ar). */
    public function erro(int $status, string $mensagem = ''): Response
    {
        $titulos = [403 => 'Acesso negado', 404 => 'Página não encontrada', 405 => 'Ação não permitida',
            500 => 'Algo deu errado'];
        $html = $this->view->render('erros/erro', [
            'titulo' => $titulos[$status] ?? 'Erro',
            'status' => $status,
            'mensagem' => $mensagem,
        ], 'simples');

        return new Response($html, $status);
    }
}
