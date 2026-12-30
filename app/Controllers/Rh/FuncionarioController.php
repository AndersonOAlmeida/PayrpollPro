<?php

namespace App\Controllers\Rh;

use App\Controllers\Controller;
use App\Core\Response;
use App\Models\Usuario;

class FuncionarioController extends Controller
{
    private const CAMPOS = ['nome', 'cpf', 'email', 'cargo', 'salario', 'dependentes', 'jornada_semanal',
        'admissao', 'controle_ponto_desde', 'ferias_quitadas_ate', 'perfil', 'senha'];

    public function index(): Response
    {
        return $this->view('rh/funcionarios', ['titulo' => 'Funcionários', 'funcionarios' => $this->app->usuarios->todos()]);
    }

    public function novo(): Response
    {
        $hoje = $this->app->agora->format('Y-m-d');

        return $this->form(new Usuario(), [
            'nome' => '', 'cpf' => '', 'email' => '', 'cargo' => '', 'salario' => '', 'dependentes' => '0',
            'jornada_semanal' => (string) $this->app->espelho->limiteSemanal($hoje), 'admissao' => $hoje,
            'controle_ponto_desde' => $hoje, 'ferias_quitadas_ate' => '', 'perfil' => 'funcionario', 'senha' => '',
        ]);
    }

    public function criar(): Response
    {
        return $this->salvar(new Usuario());
    }

    public function editar(int $id): Response
    {
        $u = $this->funcionario($id);

        return $this->form($u, [
            'nome' => $u->nome, 'cpf' => (string) $u->cpf, 'email' => $u->email, 'cargo' => $u->cargo,
            'salario' => number_format($u->salario, 2, ',', ''), 'dependentes' => (string) $u->dependentes,
            'jornada_semanal' => (string) $u->jornadaSemanal, 'admissao' => $u->admissao,
            'controle_ponto_desde' => $u->pontoDesde, 'ferias_quitadas_ate' => (string) $u->feriasQuitadasAte, 'perfil' => $u->perfil, 'senha' => '',
        ]);
    }

    public function atualizar(int $id): Response
    {
        return $this->salvar($this->funcionario($id));
    }

    public function status(int $id): Response
    {
        return $this->tentar(function () use ($id) {
            $this->app->funcionarioService->alternarStatus($this->funcionario($id), $this->usuario());
        }, 'rh/funcionarios', 'Situação atualizada.');
    }

    private function salvar(Usuario $u): Response
    {
        $dados = [];
        foreach (self::CAMPOS as $campo) {
            $dados[$campo] = $this->request->input($campo);
        }
        $erros = $this->app->funcionarioService->salvar($u, $dados, $this->usuario());
        if ($erros) {
            $dados['senha'] = '';

            return $this->form($u, $dados, $erros, 422);
        }
        $this->app->sessao->flash('sucesso', 'Cadastro salvo.');

        return $this->redirecionar('rh/funcionarios');
    }

    private function form(Usuario $u, array $dados, array $erros = [], int $status = 200): Response
    {
        return $this->view('rh/funcionario_form', [
            'titulo' => $u->id ? 'Editar funcionário' : 'Novo funcionário',
            'alvo' => $u,
            'dados' => $dados,
            'erros' => $erros,
        ], $status);
    }
}
