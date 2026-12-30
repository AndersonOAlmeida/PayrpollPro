<?php

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Response;

class HoleriteController extends Controller
{
    public function index(): Response
    {
        return $this->view('holerite/index', [
            'titulo' => 'Holerites',
            'holerites' => $this->app->holerites->doUsuario($this->usuario()->id),
        ]);
    }

    public function ver(int $id): Response
    {
        $u = $this->usuario();
        $holerite = $this->app->holerites->porId($id);
        if (!$holerite || (!$u->ehRh() && (int) $holerite['usuario_id'] !== $u->id)) {
            throw new HttpException(404);
        }

        return $this->view('holerite/ver', [
            'titulo' => 'Holerite',
            'holerite' => $holerite,
            'funcionario' => $this->funcionario((int) $holerite['usuario_id']),
        ]);
    }
}
