<?php

namespace App\Core;

class Router
{
    private $rotas = [];

    /**
     * @param string $acesso 'publico' | 'logado' | 'rh'
     */
    public function adicionar(string $metodo, string $padrao, array $acao, string $acesso): void
    {
        $regex = '#^' . preg_replace('/\{(\w+)\}/', '(?P<$1>\d+)', $padrao) . '$#';
        $this->rotas[] = [$metodo, $regex, $acao, $acesso];
    }

    /** @return array{acao:array, acesso:string, parametros:int[]} */
    public function resolver(string $metodo, string $caminho): array
    {
        $metodo = $metodo === 'HEAD' ? 'GET' : $metodo;
        $existe = false;
        foreach ($this->rotas as [$m, $regex, $acao, $acesso]) {
            if (!preg_match($regex, $caminho, $achados)) {
                continue;
            }
            $existe = true;
            if ($m !== $metodo) {
                continue;
            }
            $parametros = array_map('intval', array_values(array_filter($achados, 'is_string', ARRAY_FILTER_USE_KEY)));

            return ['acao' => $acao, 'acesso' => $acesso, 'parametros' => $parametros];
        }

        throw new HttpException($existe ? 405 : 404);
    }
}
