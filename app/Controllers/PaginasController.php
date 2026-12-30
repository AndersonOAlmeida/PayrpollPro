<?php

namespace App\Controllers;

use App\Core\Response;

class PaginasController extends Controller
{
    public function inicio(): Response
    {
        return $this->view('publico/inicio', ['titulo' => 'Início']);
    }

    public function servicos(): Response
    {
        return $this->view('publico/servicos', ['titulo' => 'Serviços']);
    }

    public function sobre(): Response
    {
        return $this->view('publico/sobre', ['titulo' => 'Sobre nós']);
    }
}
