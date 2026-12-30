<?php

namespace App\Repositories;

use App\Core\Database;
use App\Models\RegistroPonto;

class PontoRepository
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function doDia(int $usuarioId, string $data): ?RegistroPonto
    {
        return $this->hidratar($this->db->um('SELECT * FROM registros_ponto WHERE usuario_id = ? AND data = ?', [$usuarioId, $data]));
    }

    public function ultimo(int $usuarioId): ?RegistroPonto
    {
        return $this->hidratar($this->db->um('SELECT * FROM registros_ponto WHERE usuario_id = ? ORDER BY data DESC LIMIT 1', [$usuarioId]));
    }

    /** @return RegistroPonto[] indexados pela data */
    public function doMes(int $usuarioId, string $mes): array
    {
        $linhas = $this->db->todos(
            'SELECT * FROM registros_ponto WHERE usuario_id = ? AND data BETWEEN ? AND LAST_DAY(?)',
            [$usuarioId, "$mes-01", "$mes-01"]
        );
        $registros = [];
        foreach ($linhas as $linha) {
            $registros[$linha['data']] = RegistroPonto::deLinha($linha);
        }

        return $registros;
    }

    public function salvar(RegistroPonto $r): void
    {
        $this->db->executar(
            'INSERT INTO registros_ponto (usuario_id, data, entrada, saida_intervalo, retorno_intervalo, saida)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE entrada = VALUES(entrada), saida_intervalo = VALUES(saida_intervalo),
                 retorno_intervalo = VALUES(retorno_intervalo), saida = VALUES(saida)',
            [$r->usuarioId, $r->data, $r->entrada, $r->saida_intervalo, $r->retorno_intervalo, $r->saida]
        );
    }

    public function excluir(int $usuarioId, string $data): void
    {
        $this->db->executar('DELETE FROM registros_ponto WHERE usuario_id = ? AND data = ?', [$usuarioId, $data]);
    }

    public function auditar(int $usuarioId, string $data, int $autorId, ?array $antes, ?array $depois, string $motivo): void
    {
        $this->db->executar(
            'INSERT INTO ajustes_ponto (usuario_id, data, ajustado_por, antes, depois, motivo) VALUES (?, ?, ?, ?, ?, ?)',
            [$usuarioId, $data, $autorId, json_encode($antes), json_encode($depois), $motivo]
        );
    }

    public function ajustes(int $usuarioId, string $mes): array
    {
        return $this->db->todos(
            'SELECT a.*, u.nome AS autor FROM ajustes_ponto a JOIN usuarios u ON u.id = a.ajustado_por
             WHERE a.usuario_id = ? AND a.data BETWEEN ? AND LAST_DAY(?) ORDER BY a.id DESC',
            [$usuarioId, "$mes-01", "$mes-01"]
        );
    }

    private function hidratar(?array $linha): ?RegistroPonto
    {
        return $linha ? RegistroPonto::deLinha($linha) : null;
    }
}
