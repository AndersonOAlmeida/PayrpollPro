<?php

namespace App\Core;

use PDO;
use PDOStatement;

/** Conexão PDO única, criada só quando alguém precisa do banco. */
class Database
{
    private $pdo;

    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = self::conectar(Env::get('DB_NAME', 'payrollpro_v2'));
        }

        return $this->pdo;
    }

    public static function conectar(?string $banco): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=utf8mb4%s',
            Env::get('DB_HOST', '127.0.0.1'),
            Env::get('DB_PORT', '3306'),
            $banco ? ';dbname=' . $banco : ''
        );

        return new PDO($dsn, Env::get('DB_USER', 'root'), Env::get('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    public function executar(string $sql, array $parametros = []): PDOStatement
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($parametros);

        return $stmt;
    }

    public function um(string $sql, array $parametros = []): ?array
    {
        $linha = $this->executar($sql, $parametros)->fetch();

        return $linha === false ? null : $linha;
    }

    public function todos(string $sql, array $parametros = []): array
    {
        return $this->executar($sql, $parametros)->fetchAll();
    }

    public function ultimoId(): int
    {
        return (int) $this->pdo()->lastInsertId();
    }

    public function transacao(callable $acao)
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $resultado = $acao();
            $pdo->commit();

            return $resultado;
        } catch (\Throwable $erro) {
            $pdo->rollBack();
            throw $erro;
        }
    }
}
