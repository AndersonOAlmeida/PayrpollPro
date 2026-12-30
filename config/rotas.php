<?php
/** Todas as URLs do site, sem extensão de arquivo. */

use App\Controllers\AuthController;
use App\Controllers\ContaController;
use App\Controllers\FeriasController;
use App\Controllers\HoleriteController;
use App\Controllers\PaginasController;
use App\Controllers\PainelController;
use App\Controllers\PontoController;
use App\Controllers\Rh\FeriasController as RhFerias;
use App\Controllers\Rh\FolhaController as RhFolha;
use App\Controllers\Rh\FuncionarioController as RhFuncionario;
use App\Controllers\Rh\PontoController as RhPonto;
use App\Core\Router;

return static function (Router $r): void {
    $r->adicionar('GET', '/', [PaginasController::class, 'inicio'], 'publico');
    $r->adicionar('GET', '/servicos', [PaginasController::class, 'servicos'], 'publico');
    $r->adicionar('GET', '/sobre', [PaginasController::class, 'sobre'], 'publico');
    $r->adicionar('GET', '/login', [AuthController::class, 'formulario'], 'publico');
    $r->adicionar('POST', '/login', [AuthController::class, 'entrar'], 'publico');
    $r->adicionar('POST', '/logout', [AuthController::class, 'sair'], 'logado');

    $r->adicionar('GET', '/painel', [PainelController::class, 'index'], 'logado');
    $r->adicionar('GET', '/conta/senha', [ContaController::class, 'senha'], 'logado');
    $r->adicionar('POST', '/conta/senha', [ContaController::class, 'trocarSenha'], 'logado');
    $r->adicionar('GET', '/ponto', [PontoController::class, 'index'], 'logado');
    $r->adicionar('POST', '/ponto', [PontoController::class, 'registrar'], 'logado');
    $r->adicionar('GET', '/ponto/espelho', [PontoController::class, 'espelho'], 'logado');
    $r->adicionar('GET', '/ferias', [FeriasController::class, 'index'], 'logado');
    $r->adicionar('POST', '/ferias', [FeriasController::class, 'solicitar'], 'logado');
    $r->adicionar('POST', '/ferias/{id}/cancelar', [FeriasController::class, 'cancelar'], 'logado');
    $r->adicionar('GET', '/ferias/{id}/demonstrativo', [FeriasController::class, 'demonstrativo'], 'logado');
    $r->adicionar('GET', '/holerites', [HoleriteController::class, 'index'], 'logado');
    $r->adicionar('GET', '/holerites/{id}', [HoleriteController::class, 'ver'], 'logado');

    $r->adicionar('GET', '/rh/funcionarios', [RhFuncionario::class, 'index'], 'rh');
    $r->adicionar('GET', '/rh/funcionarios/novo', [RhFuncionario::class, 'novo'], 'rh');
    $r->adicionar('POST', '/rh/funcionarios/novo', [RhFuncionario::class, 'criar'], 'rh');
    $r->adicionar('GET', '/rh/funcionarios/{id}/editar', [RhFuncionario::class, 'editar'], 'rh');
    $r->adicionar('POST', '/rh/funcionarios/{id}/editar', [RhFuncionario::class, 'atualizar'], 'rh');
    $r->adicionar('POST', '/rh/funcionarios/{id}/status', [RhFuncionario::class, 'status'], 'rh');
    $r->adicionar('GET', '/rh/ponto/{id}', [RhPonto::class, 'espelho'], 'rh');
    $r->adicionar('GET', '/rh/ponto/{id}/ajustar', [RhPonto::class, 'formulario'], 'rh');
    $r->adicionar('POST', '/rh/ponto/{id}/ajustar', [RhPonto::class, 'ajustar'], 'rh');
    $r->adicionar('GET', '/rh/ferias', [RhFerias::class, 'index'], 'rh');
    $r->adicionar('POST', '/rh/ferias/{id}/decidir', [RhFerias::class, 'decidir'], 'rh');
    $r->adicionar('GET', '/rh/folha', [RhFolha::class, 'index'], 'rh');
    $r->adicionar('POST', '/rh/folha', [RhFolha::class, 'gerar'], 'rh');
};
