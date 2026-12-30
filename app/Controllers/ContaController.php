<?php

namespace App\Controllers;

use App\Core\Response;
use App\Services\RegraException;

class ContaController extends Controller
{
    public function senha(): Response
    {
        return $this->view('conta/senha', ['titulo' => 'Minha senha', 'erro' => null]);
    }

    public function trocarSenha(): Response
    {
        try {
            $this->app->auth->trocarSenha(
                $this->usuario(),
                $this->request->input('atual'),
                $this->request->input('nova'),
                $this->request->input('confirmacao')
            );
        } catch (RegraException $erro) {
            return $this->view('conta/senha', ['titulo' => 'Minha senha', 'erro' => $erro->getMessage()], 422);
        }
        $this->app->view->compartilhar('csrf', $this->app->sessao->csrf());
        $this->app->sessao->flash('sucesso', 'Senha alterada.');

        return $this->redirecionar('painel');
    }
}
