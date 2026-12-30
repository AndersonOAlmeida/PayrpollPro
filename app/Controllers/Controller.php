<?php

namespace App\Controllers;

use App\Core\App;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Usuario;
use App\Services\RegraException;

abstract class Controller
{
    protected $app;
    protected $request;

    public function __construct(App $app, Request $request)
    {
        $this->app = $app;
        $this->request = $request;
    }

    protected function view(string $view, array $dados = [], int $status = 200, string $layout = 'principal'): Response
    {
        $dados['mensagens'] = $this->app->sessao->consumirFlash();

        return new Response($this->app->view->render($view, $dados, $layout), $status);
    }

    protected function redirecionar(string $caminho): Response
    {
        return Response::redirecionar(url($caminho));
    }

    protected function usuario(): Usuario
    {
        return $this->app->auth->usuario();
    }

    protected function funcionario(int $id): Usuario
    {
        $u = $this->app->usuarios->porId($id);
        if (!$u) {
            throw new HttpException(404);
        }

        return $u;
    }

    /** Executa uma regra de negócio e volta para a página com o resultado. */
    protected function tentar(callable $acao, string $destino, ?string $sucesso = null): Response
    {
        try {
            $mensagem = $acao();
            $this->app->sessao->flash('sucesso', $sucesso ?? (string) $mensagem);
        } catch (RegraException $erro) {
            $this->app->sessao->flash('erro', $erro->getMessage());
        }

        return $this->redirecionar($destino);
    }

    /** Mês vindo da URL (AAAA-MM), com o atual como padrão. */
    protected function mes(): string
    {
        $mes = $this->request->query('mes');

        return preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $mes) ? $mes : $this->app->agora->format('Y-m');
    }

    protected function espelhoDe(Usuario $u, string $mes): array
    {
        return $this->app->espelho->mensal(
            $mes,
            $this->app->pontos->doMes($u->id, $mes),
            $this->app->ferias->intervalosAprovados($u->id),
            $u->jornadaSemanal,
            $u->pontoDesde,
            $this->app->agora
        );
    }
}
