<?php

namespace App\Controllers;

use App\Core\Response;

class PainelController extends Controller
{
    public function index(): Response
    {
        $u = $this->usuario();
        $mes = $this->app->agora->format('Y-m');
        $saldoFerias = 0;
        foreach ($this->app->feriasService->periodos($u, $this->app->agora) as $periodo) {
            $saldoFerias += $periodo['completo'] ? $periodo['saldo'] : 0;
        }

        return $this->view('painel/index', [
            'titulo' => 'Painel',
            'registro' => $this->app->pontoService->atual($u->id, $this->app->agora),
            'totais' => $this->espelhoDe($u, $mes)['totais'],
            'saldoFerias' => $saldoFerias,
            'holerite' => $this->app->holerites->doUsuario($u->id)[0] ?? null,
            'pendentes' => $u->ehRh() ? $this->app->ferias->contarPendentes() : 0,
        ]);
    }
}
