<?php

namespace App\Repositories;

use App\Core\Database;

class FeriasRepository
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function porId(int $id): ?array
    {
        return $this->db->um('SELECT * FROM ferias WHERE id = ?', [$id]);
    }

    public function doUsuario(int $usuarioId): array
    {
        return $this->db->todos('SELECT * FROM ferias WHERE usuario_id = ? ORDER BY inicio DESC', [$usuarioId]);
    }

    /** @return array<array{0:string,1:string}> intervalos aprovados */
    public function intervalosAprovados(int $usuarioId): array
    {
        return array_map(static function ($l) {
            return [$l['inicio'], $l['fim']];
        }, $this->db->todos("SELECT inicio, fim FROM ferias WHERE usuario_id = ? AND status = 'aprovada'", [$usuarioId]));
    }

    public function todasComNome(): array
    {
        return $this->db->todos(
            "SELECT f.*, u.nome FROM ferias f JOIN usuarios u ON u.id = f.usuario_id
             ORDER BY (f.status = 'pendente') DESC, f.inicio DESC"
        );
    }

    public function contarPendentes(): int
    {
        return (int) $this->db->um("SELECT COUNT(*) AS n FROM ferias WHERE status = 'pendente'")['n'];
    }

    public function criar(int $usuarioId, string $periodo, string $inicio, string $fim, int $dias, int $abono, float $salario, int $dependentes): int
    {
        $this->db->executar(
            'INSERT INTO ferias (usuario_id, periodo_inicio, inicio, fim, dias, abono_dias, salario_base, dependentes_base)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$usuarioId, $periodo, $inicio, $fim, $dias, $abono, $salario, $dependentes]
        );

        return $this->db->ultimoId();
    }

    public function decidir(int $id, string $status, int $faltas, string $observacao, int $autorId): void
    {
        $this->db->executar(
            'UPDATE ferias SET status = ?, faltas = ?, observacao = ?, decidido_por = ?, decidido_em = NOW() WHERE id = ?',
            [$status, $faltas, $observacao, $autorId, $id]
        );
    }

    public function atualizarBase(int $id, float $salario, int $dependentes): void
    {
        $this->db->executar('UPDATE ferias SET salario_base = ?, dependentes_base = ? WHERE id = ?', [$salario, $dependentes, $id]);
    }
}
