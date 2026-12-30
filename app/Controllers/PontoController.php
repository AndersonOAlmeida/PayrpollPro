<?php

namespace App\Controllers;

use App\Core\Response;

class PontoController extends Controller
{
    public function index(): Response
    {
        return $this->view('ponto/index', [
            'titulo' => 'Registrar ponto',
            'registro' => $this->app->pontoService->atual($this->usuario()->id, $this->app->agora),
            'agora' => $this->app->agora,
        ]);
    }

    public function registrar(): Response
    {
        return $this->tentar(function () {
            return $this->app->pontoService->registrar($this->usuario(), $this->request->input('marcacao'), $this->app->agora);
        }, 'ponto');
    }

    public function espelho(): Response
    {
        $u = $this->usuario();
        $mes = $this->mes();

        return $this->view('ponto/espelho', [
            'titulo' => 'Espelho de ponto',
            'funcionario' => $u,
            'mes' => $mes,
            'espelho' => $this->espelhoDe($u, $mes),
            'ajustes' => $this->app->pontos->ajustes($u->id, $mes),
            'rotaBase' => 'ponto/espelho',
            'podeAjustar' => false,
        ]);
    }
}
