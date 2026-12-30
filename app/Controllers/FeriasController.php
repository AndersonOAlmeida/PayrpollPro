<?php

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Response;

class FeriasController extends Controller
{
    public function index(): Response
    {
        $u = $this->usuario();

        return $this->view('ferias/index', [
            'titulo' => 'Férias',
            'periodos' => $this->app->feriasService->periodos($u, $this->app->agora),
            'solicitacoes' => $this->app->ferias->doUsuario($u->id),
            'minimo' => $this->app->agora->modify('+30 days')->format('Y-m-d'),
        ]);
    }

    public function solicitar(): Response
    {
        return $this->tentar(function () {
            $alerta = $this->app->feriasService->solicitar(
                $this->usuario(),
                $this->request->input('inicio'),
                (int) $this->request->input('dias'),
                (int) $this->request->input('abono'),
                $this->app->agora
            );

            return trim('Solicitação enviada para o RH. ' . $alerta);
        }, 'ferias');
    }

    public function cancelar(int $id): Response
    {
        return $this->tentar(function () use ($id) {
            $this->app->feriasService->cancelar($this->usuario(), $id);
        }, 'ferias', 'Solicitação cancelada.');
    }

    public function demonstrativo(int $id): Response
    {
        $u = $this->usuario();
        $ferias = $this->app->ferias->porId($id);
        // Mesmo erro para "não existe" e "não é seu": não revela registros alheios.
        if (!$ferias || (!$u->ehRh() && (int) $ferias['usuario_id'] !== $u->id)
            || !in_array($ferias['status'], ['pendente', 'aprovada'], true)) {
            throw new HttpException(404);
        }

        return $this->view('ferias/demonstrativo', [
            'titulo' => 'Demonstrativo de férias',
            'ferias' => $ferias,
            'funcionario' => $this->funcionario((int) $ferias['usuario_id']),
            'recibo' => $this->app->calculadora->reciboFerias(
                (float) $ferias['salario_base'],
                (int) $ferias['dependentes_base'],
                $ferias['inicio'],
                (int) $ferias['dias'],
                (int) $ferias['abono_dias']
            ),
        ]);
    }
}
