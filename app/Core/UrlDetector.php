<?php

namespace App\Core;

/** Descobre a URL base e o ambiente a partir da requisição. */
class UrlDetector
{
    /**
     * @param array $server  normalmente $_SERVER
     * @param array $opcoes  url, hosts (lista permitida), proxies (IPs confiáveis)
     * @return array{url:string, base:string, https:bool, host:string}
     */
    public static function detectar(array $server, array $opcoes = []): array
    {
        $base = self::caminhoBase($server);
        $proxy = in_array($server['REMOTE_ADDR'] ?? '', $opcoes['proxies'] ?? [], true);

        $https = (!empty($server['HTTPS']) && strtolower($server['HTTPS']) !== 'off')
            || (string) ($server['SERVER_PORT'] ?? '') === '443'
            || ($proxy && strtolower($server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        $host = ($proxy && !empty($server['HTTP_X_FORWARDED_HOST']))
            ? trim(explode(',', $server['HTTP_X_FORWARDED_HOST'])[0])
            : (string) ($server['HTTP_HOST'] ?? '');

        if (!preg_match('/^(\[[0-9a-f:]+\]|[a-z0-9.\-]+)(:\d{1,5})?$/i', $host)) {
            $host = (string) ($server['SERVER_NAME'] ?? 'localhost');
        }
        $permitidos = $opcoes['hosts'] ?? [];
        if ($permitidos && !in_array(strtolower(self::semPorta($host)), array_map('strtolower', $permitidos), true)) {
            $host = $permitidos[0];
        }

        $forcada = rtrim($opcoes['url'] ?? '', '/');
        if ($forcada !== '') {
            $partes = parse_url($forcada);

            return [
                'url' => $forcada,
                'base' => rtrim($partes['path'] ?? '', '/'),
                'https' => ($partes['scheme'] ?? '') === 'https',
                'host' => self::semPorta($partes['host'] ?? $host),
            ];
        }

        return [
            'url' => ($https ? 'https' : 'http') . '://' . $host . $base,
            'base' => $base,
            'https' => $https,
            'host' => self::semPorta($host),
        ];
    }

    /** Só para identificação: não usar em decisões de segurança. */
    public static function ambiente(string $host): string
    {
        $host = strtolower(trim($host, '[]'));
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || preg_match('/\.(local|test|localhost)$/', $host)
            || preg_match('/^(10\.\d+|192\.168|172\.(1[6-9]|2\d|3[01]))\.\d+\.\d+$/', $host)) {
            return 'local';
        }
        if (preg_match('/(^|[.\-])(hml|homolog|homologacao|staging|dev|teste)([.\-]|$)/', $host)) {
            return 'homologacao';
        }

        return 'producao';
    }

    private static function caminhoBase(array $server): string
    {
        $base = rtrim(str_replace('\\', '/', dirname($server['SCRIPT_NAME'] ?? '/index.php')), '/.');
        $uri = (string) parse_url($server['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        // Quando o .htaccess da raiz reescreve para public/, o "/public" não aparece na URL.
        if (substr($base, -7) === '/public' && strpos($uri . '/', $base . '/') !== 0) {
            $base = substr($base, 0, -7);
        }

        return $base;
    }

    private static function semPorta(string $host): string
    {
        return preg_replace('/:\d+$/', '', $host);
    }
}
