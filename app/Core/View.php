<?php

namespace App\Core;

class View
{
    private $compartilhado = [];

    public function compartilhar(string $chave, $valor): void
    {
        $this->compartilhado[$chave] = $valor;
    }

    public function render(string $view, array $dados = [], string $layout = 'principal'): string
    {
        $dados += $this->compartilhado;
        $dados['conteudo'] = $this->parcial($view, $dados);

        return $this->parcial('layouts/' . $layout, $dados);
    }

    private function parcial(string $__view, array $__dados): string
    {
        extract($__dados, EXTR_SKIP);
        ob_start();
        require RAIZ . '/app/Views/' . $__view . '.php';

        return (string) ob_get_clean();
    }
}
