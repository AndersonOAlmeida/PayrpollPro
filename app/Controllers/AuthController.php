<?php

namespace App\Controllers;

use App\Core\Response;
use App\Services\RegraException;

class AuthController extends Controller
{
    public function formulario(): Response
    {
        if ($this->app->auth->usuario()) {
            return $this->redirecionar('painel');
        }

        return $this->view('auth/login', ['titulo' => 'Entrar', 'login' => '', 'erro' => null]);
    }

    public function entrar(): Response
    {
        $login = $this->request->input('login');
        try {
            $senha = $this->request->input('senha');
            $usuario = $this->app->auth->entrar($login, $senha, $this->request->ip());
        } catch (RegraException $erro) {
            return $this->view('auth/login', ['titulo' => 'Entrar', 'login' => $login, 'erro' => $erro->getMessage()], 422);
        }
        $this->app->sessao->flash('sucesso', 'Olá, ' . $usuario->primeiroNome() . '!');

        return $this->redirecionar('painel');
    }

    public function sair(): Response
    {
        $this->app->auth->sair();
        $this->app->sessao->flash('sucesso', 'Você saiu da sua conta.');

        return $this->redirecionar('login');
    }
}
