<?php
/**
 * Configuração geral, incluída uma única vez para todas as páginas
 * (public/index.php, instalador e testes).
 *
 * Define as variáveis globais $url (URL base do ambiente atual) e $ambiente,
 * além das funções url(), asset() e e().
 */

use App\Core\Env;
use App\Core\UrlDetector;

define('RAIZ', dirname(__DIR__));

require_once RAIZ . '/app/Core/Autoloader.php';

Env::carregar(RAIZ . '/.env');
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

$lista = static function (string $valor): array {
    return array_values(array_filter(array_map('trim', explode(',', $valor))));
};

$deteccao = UrlDetector::detectar($_SERVER, [
    'url' => Env::get('APP_URL'),
    'hosts' => $lista(Env::get('APP_ALLOWED_HOSTS')),
    'proxies' => $lista(Env::get('APP_TRUSTED_PROXIES')),
]);

$url = $deteccao['url'];
$ambiente = Env::get('APP_ENV') ?: UrlDetector::ambiente($deteccao['host']);

define('BASE_PATH', $deteccao['base']);
define('EM_HTTPS', $deteccao['https']);
define('DEBUG', Env::get('APP_DEBUG') === 'true');

ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', RAIZ . '/storage/logs/app.log');
error_reporting(E_ALL);

/** URL absoluta de uma rota: url('ponto/espelho') */
function url(string $caminho = ''): string
{
    global $url;

    return $url . '/' . ltrim($caminho, '/');
}

/** URL de arquivo estático, com versão para evitar cache antigo após deploy. */
function asset(string $caminho): string
{
    $arquivo = RAIZ . '/public/assets/' . $caminho;
    $versao = is_file($arquivo) ? '?v=' . filemtime($arquivo) : '';

    return url('assets/' . $caminho) . $versao;
}

/** Escape de saída HTML. */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
