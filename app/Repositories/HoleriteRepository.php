<?php

namespace App\Repositories;

use App\Core\Database;

class HoleriteRepository
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function porId(int $id): ?array
    {
        $linha = $this->db->um('SELECT * FROM holerites WHERE id = ?', [$id]);
        if ($linha) {
            $linha['itens'] = json_decode($linha['itens'], true);
        }

        return $linha;
    }

    public function doUsuario(int $usuarioId): array
    {
        return $this->db->todos('SELECT * FROM holerites WHERE usuario_id = ? ORDER BY competencia DESC', [$usuarioId]);
    }

    public function daCompetencia(string $competencia): array
    {
        return $this->db->todos(
            'SELECT h.*, u.nome FROM holerites h JOIN usuarios u ON u.id = h.usuario_id WHERE competencia = ? ORDER BY u.nome',
            [$competencia]
        );
    }

    /** Gerar de novo a mesma competência substitui o holerite anterior. */
    public function salvar(int $usuarioId, string $competencia, float $salario, array $h, int $autorId): void
    {
        $this->db->executar(
            'INSERT INTO holerites (usuario_id, competencia, salario_base, itens, bruto, descontos, liquido, fgts, aviso, gerado_por)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE salario_base = VALUES(salario_base), itens = VALUES(itens), bruto = VALUES(bruto),
                 descontos = VALUES(descontos), liquido = VALUES(liquido), fgts = VALUES(fgts), aviso = VALUES(aviso),
                 gerado_por = VALUES(gerado_por), gerado_em = NOW()',
            [$usuarioId, $competencia, $salario, json_encode($h['itens'], JSON_UNESCAPED_UNICODE),
                $h['bruto'], $h['descontos'], $h['liquido'], $h['fgts'], (string) $h['aviso'], $autorId]
        );
    }
}
