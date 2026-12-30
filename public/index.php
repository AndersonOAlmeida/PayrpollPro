<?php
/** Front controller: única porta de entrada da aplicação. */

require dirname(__DIR__) . '/config/geral.php';

use App\Core\App;
use App\Core\HttpException;
use App\Core\Request;

$app = new App();

try {
    $resposta = $app->tratar(Request::capturar(BASE_PATH));
} catch (HttpException $erro) {
    $resposta = $app->erro($erro->getCode(), $erro->getMessage());
} catch (\Throwable $erro) {
    error_log((string) $erro);
    $resposta = $app->erro(500, DEBUG ? (string) $erro : 'Tente novamente em instantes. O erro foi registrado.');
}

$resposta->enviar();
