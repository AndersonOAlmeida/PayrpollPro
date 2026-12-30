<?php

namespace App\Services;

use App\Core\Database;
use App\Models\Usuario;
use App\Repositories\FeriasRepository;
use App\Repositories\UsuarioRepository;
use DateTimeImmutable;

class FeriasService
{
    private $db;
    private $ferias;
    private $usuarios;
    private $regras;

    public function __construct(Database $db, FeriasRepository $ferias, UsuarioRepository $usuarios, RegrasFerias $regras)
    {
        $this->db = $db;
        $this->ferias = $ferias;
        $this->usuarios = $usuarios;
        $this->regras = $regras;
    }

    public function periodos(Usuario $u, DateTimeImmutable $hoje): array
    {
        return $this->regras->periodos($u->admissao, $this->ferias->doUsuario($u->id), $hoje, $u->feriasQuitadasAte);
    }

    /** @return ?string alerta a mostrar ao usuário */
    public function solicitar(Usuario $u, string $inicio, int $dias, int $abono, DateTimeImmutable $hoje): ?string
    {
        return $this->db->transacao(function () use ($u, $inicio, $dias, $abono, $hoje) {
            $this->usuarios->bloquear($u->id);
            $r = $this->regras->validar($u->admissao, $this->ferias->doUsuario($u->id), $inicio, $dias, $abono, $hoje, $u->feriasQuitadasAte);
            $this->ferias->criar($u->id, $r['periodo_inicio'], $inicio, $r['fim'], $dias, $abono, $u->salario, $u->dependentes);

            return $r['alerta'];
        });
    }

    public function cancelar(Usuario $u, int $id): void
    {
        $s = $this->ferias->porId($id);
        if (!$s || (int) $s['usuario_id'] !== $u->id || $s['status'] !== 'pendente') {
            throw new RegraException('Só é possível cancelar uma solicitação sua que esteja pendente.');
        }
        $this->ferias->decidir($id, 'cancelada', (int) $s['faltas'], 'Cancelada pelo funcionário', $u->id);
    }

    public function decidir(Usuario $autor, int $id, string $decisao, int $faltas, string $observacao, DateTimeImmutable $hoje): void
    {
        $this->db->transacao(function () use ($autor, $id, $decisao, $faltas, $observacao, $hoje) {
            $s = $this->ferias->porId($id);
            if (!$s) {
                throw new RegraException('Solicitação não encontrada.');
            }
            $this->usuarios->bloquear((int) $s['usuario_id']);
            $s = $this->ferias->porId($id);
            $alvo = $this->usuarios->porId((int) $s['usuario_id']);

            if ($alvo->id === $autor->id) {
                throw new RegraException('Suas próprias férias precisam ser decididas por outra pessoa do RH.');
            }
            if ($decisao === 'cancelar') {
                if ($s['status'] !== 'aprovada' || $s['inicio'] <= $hoje->format('Y-m-d')) {
                    throw new RegraException('Só é possível cancelar férias aprovadas que ainda não começaram.');
                }
                $this->ferias->decidir($id, 'cancelada', (int) $s['faltas'], $observacao, $autor->id);

                return;
            }
            if ($s['status'] !== 'pendente') {
                throw new RegraException('Esta solicitação já foi decidida.');
            }
            if ($decisao === 'recusar') {
                $this->ferias->decidir($id, 'recusada', 0, $observacao, $autor->id);

                return;
            }
            if ($decisao !== 'aprovar') {
                throw new RegraException('Decisão inválida.');
            }
            if ($s['inicio'] < $hoje->format('Y-m-d')) {
                throw new RegraException('A data de início já passou: recuse e peça uma nova solicitação.');
            }
            if ($faltas < 0 || $faltas > 365) {
                throw new RegraException('Quantidade de faltas inválida.');
            }

            // Reconfere o saldo com as faltas informadas (art. 130).
            $usados = 0;
            $maiorFaltas = $faltas;
            foreach ($this->ferias->doUsuario($alvo->id) as $outra) {
                if ($outra['periodo_inicio'] === $s['periodo_inicio'] && in_array($outra['status'], ['pendente', 'aprovada'], true)) {
                    $usados += $outra['dias'] + $outra['abono_dias'];
                    $maiorFaltas = max($maiorFaltas, (int) $outra['faltas']);
                }
            }
            $direito = $this->regras->diasDeDireito($maiorFaltas);
            if ($usados > $direito) {
                throw new RegraException("Com $maiorFaltas faltas o direito é de $direito dias, mas há $usados solicitados.");
            }
            if ($s['abono_dias'] > intdiv($direito, 3)) {
                throw new RegraException('Com essas faltas, o abono solicitado passa de 1/3 do direito.');
            }

            $this->ferias->atualizarBase($id, $alvo->salario, $alvo->dependentes);
            $this->ferias->decidir($id, 'aprovada', $faltas, $observacao, $autor->id);
        });
    }
}
