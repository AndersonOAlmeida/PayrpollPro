<?php

namespace App\Controllers\Rh;

use App\Controllers\Controller;
use App\Core\Response;

class FolhaController extends Controller
{
    public function index(): Response
    {
        $mes = $this->mes();

        return $this->view('rh/folha', [
            'titulo' => 'Folha de pagamento',
            'mes' => $mes,
            'mesAtual' => $this->app->agora->format('Y-m'),
            'holerites' => $this->app->holerites->daCompetencia($mes),
        ]);
    }

    public function gerar(): Response
    {
        $mes = $this->request->input('mes');

        return $this->tentar(function () use ($mes) {
            $n = $this->app->folhaService->gerar($mes, $this->usuario(), $this->app->agora);

            return "$n holerite(s) gerado(s).";
        }, 'rh/folha?mes=' . rawurlencode($mes));
    }
}
