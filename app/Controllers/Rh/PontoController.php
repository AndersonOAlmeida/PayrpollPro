<?php

namespace App\Controllers\Rh;

use App\Controllers\Controller;
use App\Core\Response;
use App\Models\RegistroPonto;
use App\Models\Usuario;
use App\Services\RegraException;

class PontoController extends Controller
{
    public function espelho(int $id): Response
    {
        $u = $this->funcionario($id);
        $mes = $this->mes();

        return $this->view('ponto/espelho', [
            'titulo' => 'Espelho de ' . $u->nome,
            'funcionario' => $u,
            'mes' => $mes,
            'espelho' => $this->espelhoDe($u, $mes),
            'ajustes' => $this->app->pontos->ajustes($u->id, $mes),
            'rotaBase' => "rh/ponto/{$u->id}",
            'podeAjustar' => $u->id !== $this->usuario()->id,
        ]);
    }

    public function formulario(int $id): Response
    {
        $u = $this->funcionario($id);
        $data = $this->request->query('data');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            $data = $this->app->agora->format('Y-m-d');
        }
        $registro = $this->app->pontos->doDia($u->id, $data);
        $horarios = [];
        foreach (array_keys(RegistroPonto::MARCACOES) as $campo) {
            $horarios[$campo] = $registro && $registro->$campo ? $registro->hora($campo) : '';
        }

        return $this->form($u, $data, $horarios, '');
    }

    public function ajustar(int $id): Response
    {
        $u = $this->funcionario($id);
        $data = $this->request->input('data');
        $motivo = $this->request->input('motivo');
        $horarios = [];
        foreach (array_keys(RegistroPonto::MARCACOES) as $campo) {
            $horarios[$campo] = $this->request->input($campo);
        }
        try {
            $this->app->pontoService->ajustar($u, $this->usuario(), $data, $horarios, $motivo, $this->app->agora);
        } catch (RegraException $erro) {
            return $this->form($u, $data, $horarios, $motivo, $erro->getMessage(), 422);
        }
        $this->app->sessao->flash('sucesso', 'Ponto ajustado e registrado na auditoria.');

        return $this->redirecionar("rh/ponto/{$u->id}?mes=" . substr($data, 0, 7));
    }

    private function form(Usuario $u, string $data, array $horarios, string $motivo, ?string $erro = null, int $status = 200): Response
    {
        return $this->view('rh/ajuste', [
            'titulo' => 'Ajustar ponto',
            'alvo' => $u,
            'data' => $data,
            'horarios' => $horarios,
            'motivo' => $motivo,
            'erro' => $erro,
        ], $status);
    }
}
