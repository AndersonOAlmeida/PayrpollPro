<?php

namespace App\Controllers\Rh;

use App\Controllers\Controller;
use App\Core\Response;

class FeriasController extends Controller
{
    public function index(): Response
    {
        return $this->view('rh/ferias', [
            'titulo' => 'Aprovação de férias',
            'solicitacoes' => $this->app->ferias->todasComNome(),
            'hoje' => $this->app->agora->format('Y-m-d'),
        ]);
    }

    public function decidir(int $id): Response
    {
        return $this->tentar(function () use ($id) {
            $this->app->feriasService->decidir(
                $this->usuario(),
                $id,
                $this->request->input('decisao'),
                (int) $this->request->input('faltas'),
                mb_substr($this->request->input('observacao'), 0, 255),
                $this->app->agora
            );
        }, 'rh/ferias', 'Decisão registrada.');
    }
}
